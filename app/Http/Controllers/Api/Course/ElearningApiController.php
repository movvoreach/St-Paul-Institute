<?php

namespace App\Http\Controllers\Api\Course;

use App\Models\LessonProgress;
use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContentLessonResource;
use App\Http\Resources\CourseResource;
use App\Models\ContentLesson;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ElearningApiController extends Controller
{
    use ScopesCourseAccess;

    /**
     * A course's visible lessons. Anyone who may see the course gets the outline
     * (titles, types, durations); only people who may study it get the content.
     */
    public function lessons(Request $request, Course $course): AnonymousResourceCollection
    {
        $user = $request->user('sanctum');
        abort_unless($this->canSeeCourse($user, $course), 404);
        $full = $this->canStudyCourse($user, $course);

        $lessons = $course->lessons()
            ->where('visibility', 'visible')
            ->orderBy('module_number')
            ->orderBy('position')
            ->get();

        return ContentLessonResource::collection($lessons->map(fn ($l) => $full ? $l : $l->setAttribute('outline_only', true)));
    }

    /**
     * One lesson's full content: signed-in students enrolled in the course,
     * staff assigned to it, or admins. Hidden lessons are for staff only.
     */
    public function showLesson(Request $request, ContentLesson $lesson): ContentLessonResource
    {
        $user = $request->user();
        $course = $lesson->course;
        abort_unless($course && $this->canSeeCourse($user, $course), 404);
        abort_unless($this->canStudyCourse($user, $course), 403, 'Enrol in this course to open its lessons.');
        abort_if($lesson->visibility !== 'visible' && ! $user->isStaff(), 404);

        return new ContentLessonResource($lesson->load(['course', 'courseModule']));
    }

    /** Stream a lesson video using the short-lived signature issued to course learners. */
    public function streamVideo(ContentLesson $lesson): BinaryFileResponse|RedirectResponse
    {
        $path = data_get($lesson->metadata, 'video.upload_path');
        $disk = Storage::disk('public');
        abort_unless($path && $disk->exists($path), 404);

        if (config('filesystems.disks.public.driver') === 's3') {
            return redirect()->away($disk->temporaryUrl($path, now()->addHours(2)));
        }

        $response = response()->file($disk->path($path), [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Get user course progress.
     */
    public function progress(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        $student = $user ? Student::where('email', $user->email)->first() : null;

        // Real progress from lesson_progress (fallback: a completed enrollment counts as 100%)
        $totalLessons = $course->lessons()->count();
        $completedLessons = $user
            ? LessonProgress::where('user_id', $user->id)->where('course_id', $course->course_id)
                ->where('status', 'completed')->pluck('content_lesson_id')->toArray()
            : [];

        if ($student && Enrollment::where('student_id', $student->student_id)
            ->where('course_id', $course->course_id)->where('status', 'completed')->exists()) {
            $completedLessons = $course->lessons()->pluck('content_lesson_id')->toArray();
        }

        $completedCount = count($completedLessons);
        $percentage = $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0;

        return response()->json([
            'data' => [
                'course_id' => $course->course_id,
                'completed_lessons' => $completedLessons,
                'percentage' => $percentage,
                'total_lessons' => $totalLessons,
                'completed_count' => $completedCount,
            ],
        ]);
    }

    /**
     * Mark a lesson as started.
     */
    public function startLesson(Request $request, ContentLesson $lesson): JsonResponse
    {
        $this->ensureCanStudy($request, $lesson);

        if ($request->user()) {
            LessonProgress::firstOrCreate(
                ['user_id' => $request->user()->id, 'content_lesson_id' => $lesson->content_lesson_id],
                ['course_id' => $lesson->course_id, 'status' => 'in_progress'],
            );
        }

        return response()->json([
            'message' => 'Lesson started',
            'lesson_id' => $lesson->content_lesson_id,
            'status' => 'in_progress',
        ]);
    }

    /**
     * Mark a lesson as completed.
     */
    public function completeLesson(Request $request, ContentLesson $lesson): JsonResponse
    {
        $this->ensureCanStudy($request, $lesson);

        if (in_array($lesson->content_type, ['quiz', 'assignment'], true)) {
            abort_unless(\App\Services\CourseWorkCompletion::satisfied(
                $lesson->course_id, $request->user()->id, $lesson->content_type
            ), 422, 'Complete the published coursework first.');
        } elseif ($lesson->content_type === 'video' && ($lesson->video_url || data_get($lesson->metadata, 'video.upload_path'))) {
            $request->validate(['watched_percent' => ['required', 'numeric', 'between:90,100']]);
        }

        if ($request->user()) {
            LessonProgress::updateOrCreate(
                ['user_id' => $request->user()->id, 'content_lesson_id' => $lesson->content_lesson_id],
                ['course_id' => $lesson->course_id, 'status' => 'completed', 'completed_at' => now()],
            );
        }

        return response()->json([
            'message' => 'Lesson marked as completed',
            'lesson_id' => $lesson->content_lesson_id,
            'status' => 'completed',
        ]);
    }

    /**
     * Get all enrolled courses for the logged-in student.
     */
    public function enrollments(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['data' => []]);
        }

        // Reading must never create records: staff (and new users) simply have no enrolments.
        $student = Student::where('email', $user->email)->first();
        if (! $student) {
            return response()->json(['data' => []]);
        }

        $enrollments = Enrollment::with(['course.category', 'course.teachers', 'course.lessons', 'semester'])
            ->where('student_id', $student->student_id)
            ->latest('enrollment_id')
            ->get();

        $courses = $enrollments->map(function ($enrollment) use ($user) {
            $course = $enrollment->course;
            if (!$course) {
                return null;
            }
            $courseData = (new CourseResource($course))->resolve();
            $courseData['enrollment_status'] = $enrollment->status;
            $courseData['semester_phase'] = $enrollment->semester?->phase;
            $courseData['enrollment_date'] = $enrollment->enrollment_date;
            $total = $course->lessons->count();
            $doneIds = LessonProgress::where('user_id', $user->id)->where('course_id', $course->course_id)
                ->where('status', 'completed')->pluck('content_lesson_id');
            $done = $doneIds->count();
            $courseData['progress'] = $enrollment->status === 'completed'
                ? 100
                : ($total > 0 ? (int) round(min($done, $total) / $total * 100) : 0);

            // Same order as GET courses/{id}/lessons, so "continue" opens the right lesson.
            $visible = $course->lessons->where('visibility', 'visible')
                ->sortBy([['module_number', 'asc'], ['position', 'asc']])->values();
            $completedVisible = $visible->whereIn('content_lesson_id', $doneIds);
            $courseData['total_lessons'] = $visible->count();
            $courseData['completed_count'] = $enrollment->status === 'completed' ? $visible->count() : $completedVisible->count();
            $courseData['completed_minutes'] = (int) ($enrollment->status === 'completed' ? $visible : $completedVisible)->sum('duration_minutes');
            $courseData['next_lesson_id'] = ($visible->first(fn ($l) => ! $doneIds->contains($l->content_lesson_id)) ?? $visible->first())?->content_lesson_id;
            return $courseData;
        })->filter()->values();

        return response()->json(['data' => $courses]);
    }

    /**
     * Enroll the logged-in user in a course.
     */
    public function enroll(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Self-enrolment is for student accounts only: staff accounts must never be turned into students.
        abort_if($user->isStaff() || ! $user->hasRole('student'), 403, 'Only student accounts can enrol themselves. Staff are assigned to courses by an administrator.');
        abort_unless($this->canSeeCourse($user, $course), 404);
        abort_if($course->isArchived(), 403, 'This course has been archived and is closed for enrolment.');
        abort_unless($course->isApproved(), 403, 'This course is not open yet.');
        abort_if($course->visibility === 'private', 403, 'This course is private. Ask your teacher to enrol you.');

        $existing = Student::where('email', $user->email)->first();
        abort_if($existing?->isArchived(), 403, 'Your student record is archived. Please contact the academic office.');

        $student = $existing ?? Student::create([
            'email' => $user->email,
            'student_code' => $this->nextStudentCode(),
            'first_name' => $user->name,
            'status' => 'active',
        ]);

        $enrollment = Enrollment::firstOrCreate(
            [
                'student_id' => $student->student_id,
                'course_id' => $course->course_id,
            ],
            [
                'enrollment_date' => now()->toDateString(),
                'status' => 'studying',
                'note' => 'Self-enrolled via e-learning portal.',
            ]
        );

        return response()->json([
            'message' => 'Successfully enrolled in course',
            'data' => [
                'enrollment_id' => $enrollment->enrollment_id,
                'course_id' => $course->course_id,
                'status' => $enrollment->status,
            ],
        ], 201);
    }

    /** Only students enrolled in the lesson's course (or staff) can record progress on it. */
    private function ensureCanStudy(Request $request, ContentLesson $lesson): void
    {
        $user = $request->user();
        abort_unless($user, 401);
        abort_unless($lesson->course && $this->canStudyCourse($user, $lesson->course), 403, 'Enrol in this course first.');
    }

    /** Next free STU-#### code (codes are unique, so never derive them from the user id). */
    private function nextStudentCode(): string
    {
        $n = (int) Student::max('student_id') + 1;
        do {
            $code = 'STU-'.str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (Student::where('student_code', $code)->exists());

        return $code;
    }
}
