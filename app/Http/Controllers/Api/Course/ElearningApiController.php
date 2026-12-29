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
use Illuminate\Support\Facades\DB;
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

        return ContentLessonResource::collection($lessons->map(fn ($l) => $full && ($user->isStaff() || !$l->locked()) ? $l : $l->setAttribute('outline_only', true)));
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

        abort_if(!$user->isStaff() && $lesson->locked(), 403, 'Lesson locked.');
        return new ContentLessonResource($lesson->load(['course', 'courseModule']));
    }

    /** Stream a lesson video using the short-lived signature issued to course learners. */
    public function download(ContentLesson $lesson, string $slot)
    {
        $meta = $lesson->metadata;
        abort_unless($slot === 'document' || ctype_digit($slot), 404);
        $path = $slot === 'document' ? (data_get($meta, 'document.path') ?: $lesson->file_path)
            : data_get($meta, "attachments.$slot.path");
        $disk = Storage::disk(($meta['private_files'] ?? false) ? 'local' : 'public');
        abort_unless($path && $disk->exists($path), 404);
        return $disk->download($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function streamVideo(ContentLesson $lesson): BinaryFileResponse|RedirectResponse
    {
        $path = data_get($lesson->metadata, 'video.upload_path');
        $disk = Storage::disk(data_get($lesson->metadata, 'private_files') ? 'local' : 'public');
        abort_unless($path && $disk->exists($path), 404);

        if (!data_get($lesson->metadata, 'private_files') && config('filesystems.disks.public.driver') === 's3') {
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
        abort_unless($this->canStudyCourse($user, $course), 403);
        return response()->json(['data' => \App\Services\LearningProgress::forCourse($course, $user)]);
    }

    public function journal(Request $request, ContentLesson $lesson): JsonResponse
    {
        $this->ensureCanStudy($request, $lesson);
        if ($request->isMethod('get')) {
            $notes = LessonProgress::where('user_id',$request->user()->id)->where('content_lesson_id',$lesson->getKey())->value('notes');
            return response()->json(['notes'=>$notes]);
        }
        $fields = $request->validate(['bookmarked'=>'sometimes|boolean','notes'=>'sometimes|nullable|string|max:10000']);
        $row = LessonProgress::firstOrCreate(
            ['user_id'=>$request->user()->id, 'content_lesson_id'=>$lesson->getKey()],
            ['course_id'=>$lesson->course_id, 'status'=>'in_progress']
        );
        $row->forceFill($fields)->save();
        return response()->json($row->only('bookmarked','notes'));
    }

    public function activity(Request $request, ContentLesson $lesson): JsonResponse
    {
        $this->ensureCanStudy($request, $lesson);
        $v = $request->validate(['watched_percent' => 'sometimes|numeric|between:0,100']);
        $row = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $lesson, $v) {
            $key = ['user_id' => $request->user()->id, 'content_lesson_id' => $lesson->getKey()];
            LessonProgress::firstOrCreate($key, ['course_id' => $lesson->course_id, 'status'=>'in_progress']);
            $row = LessonProgress::where($key)->lockForUpdate()->firstOrFail();
            $now = now();
            if ($row->last_activity_at && !$request->boolean('new_visit')) {
                $delta = $now->timestamp - strtotime($row->last_activity_at);
                if ($delta > 0 && $delta <= 45) $row->study_seconds += $delta;
            }
            $day = $now->copy()->tz('Asia/Phnom_Penh')->toDateString();
            $visitKey = $key + ['course_id'=>$lesson->course_id, 'study_day'=>$day];
            $visit = DB::table('lesson_visits')->where($visitKey)->latest('id')->first();
            $gap = $visit ? $now->timestamp - strtotime($visit->last_seen) : null;
            if (!$visit || $gap > 45 || $request->boolean('new_visit')) {
                DB::table('lesson_visits')->insert($visitKey + ['started_at'=>$now,'last_seen'=>$now]);
            } elseif ($gap > 0) {
                DB::table('lesson_visits')->where('id',$visit->id)->update(['seconds'=>$visit->seconds+$gap,'last_seen'=>$now]);
            }
            $row->last_activity_at = $now;
            $row->watched_percent = max($row->watched_percent, (int) ($v['watched_percent'] ?? 0));
            $row->save();
            return $row;
        });
        return response()->json(['data' => $row->only('study_seconds', 'watched_percent')]);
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
                ['course_id' => $lesson->course_id, 'status' => 'completed', 'completed_at' => now()]
                    + ($lesson->content_type === 'video' && $request->has('watched_percent') ? ['watched_percent' => min(100, max(0, $request->integer('watched_percent')))] : []),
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
            $progress = \App\Services\LearningProgress::forCourse($course, $user);
            $courseData['progress'] = $progress['percentage'];
            $visible = $course->lessons->where('visibility', 'visible')
                ->sortBy([['module_number', 'asc'], ['position', 'asc']])->values();
            $courseData['total_lessons'] = $progress['total_lessons'];
            $courseData['completed_count'] = $progress['completed_count'];
            $courseData['completed_minutes'] = $visible->whereIn('content_lesson_id', $progress['completed_lessons'])->sum('duration_minutes');
            $courseData['study_seconds'] = $progress['study_seconds'];
            $next = ($visible->first(fn ($l) => !$l->locked() && in_array($l->getKey(), $progress['remaining_lessons'])) ?? $visible->first(fn ($l) => !$l->locked()));
            $courseData['next_lesson_id'] = $next?->getKey();
            $courseData['next_lesson_title'] = $next?->title;
            $courseData['next_lesson_type'] = $next?->content_type;
            $courseData['last_activity_at'] = $progress['last_activity_at'];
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

        abort_unless($course->eligible($student->student_id), 422, 'Complete the prerequisite courses first.');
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
        abort_if(!$user->isStaff() && ($lesson->visibility !== 'visible' || $lesson->locked()), 403);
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
