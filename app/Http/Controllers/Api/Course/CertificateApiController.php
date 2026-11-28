<?php

namespace App\Http\Controllers\Api\Course;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Course completion records for the signed-in learner: one per enrolled course
 * whose visible lessons are all completed (or whose enrolment is marked completed).
 */
class CertificateApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->records($request->user())->values()]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $record = $this->records($request->user())->firstWhere('id', $id);
        abort_unless($record, 404, 'No completion record for this course.');

        return response()->json(['data' => $record]);
    }

    private function records(User $user): Collection
    {
        $student = Student::where('email', $user->email)->first();
        if (! $student) {
            return collect();
        }

        $latin = trim(($user->first_name_latin ?? '').' '.($user->last_name_latin ?? ''));
        $name = $latin ?: $user->name;

        return Enrollment::with('course')
            ->where('student_id', $student->student_id)
            ->get()
            ->map(function (Enrollment $enrollment) use ($user, $name) {
                $course = $enrollment->course;
                if (! $course instanceof Course) {
                    return null;
                }
                $lessonIds = $course->lessons()->where('visibility', 'visible')->pluck('content_lesson_id');
                $done = LessonProgress::where('user_id', $user->id)
                    ->whereIn('content_lesson_id', $lessonIds)
                    ->where('status', 'completed');
                $completed = (clone $done)->count();
                $issued = (clone $done)->max('completed_at') ?? $enrollment->updated_at ?? $enrollment->created_at;
                $finished = $enrollment->status === 'completed'
                    || ($lessonIds->count() > 0 && $completed >= $lessonIds->count());
                if (! $finished) {
                    return null;
                }

                return [
                    'id' => $course->course_id,
                    'course_id' => $course->course_id,
                    'course_code' => $course->course_code,
                    'course_title' => $course->course_name,
                    'student_name' => $name,
                    'total_lessons' => $lessonIds->count(),
                    'completed_lessons' => $enrollment->status === 'completed' ? $lessonIds->count() : $completed,
                    'issue_date' => $issued ? Carbon::parse($issued)->toIso8601String() : null,
                    'credential_id' => sprintf('SPI-%s-%05d-%05d', strtoupper($course->course_code ?: 'CRS'), $course->course_id, $user->id),
                ];
            })
            ->filter();
    }
}
