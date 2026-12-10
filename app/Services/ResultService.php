<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\GradingPolicy;
use Illuminate\Support\Facades\DB;

/**
 * Official course results. "Finalize" saves each student's final score, letter,
 * grade points and credits on the enrolment (and marks it completed), so the
 * transcript no longer changes when homework or attendance is edited later.
 * Students without any score are skipped (never given an invented grade).
 */
class ResultService
{
    public function __construct(private readonly GradebookService $gradebook) {}

    /** @return array{finalized:int, skipped:int, already:int} */
    public function finalizeCourse(Course $course, User $by, ?array $studentIds = null): array
    {
        [$rows] = $this->gradebook->forCourse($course);
        $scores = $rows->keyBy('id');
        $credits = $course->effectiveCredits();
        $result = ['finalized' => 0, 'skipped' => 0, 'already' => 0];

        DB::transaction(function () use ($course, $by, $studentIds, $scores, $credits, &$result) {
            $enrollments = Enrollment::where('course_id', $course->course_id)
                ->where('status', '!=', 'dropped')
                ->when($studentIds, fn ($q) => $q->whereIn('student_id', $studentIds))
                ->lockForUpdate()->get();

            foreach ($enrollments as $e) {
                if ($e->isFinalized()) {
                    $result['already']++;

                    continue;
                }
                $overall = $scores[$e->student_id]['overall'] ?? null;
                if ($overall === null) {
                    $result['skipped']++;

                    continue;
                }
                $letter = GradingPolicy::letter($overall);
                $old = $e->only(['status', 'final_score', 'final_letter']);
                $e->update([
                    'status' => 'completed',
                    'final_score' => $overall,
                    'final_letter' => $letter,
                    'grade_points' => GradingPolicy::gradePoints($letter),
                    'credits' => $credits,
                    'result_finalized_at' => now(),
                    'result_finalized_by' => $by->id,
                ]);
                AuditLog::record('result.finalized', $e, "Finalized {$course->course_code} result for student #{$e->student_id}: {$overall} ({$letter})",
                    $old, $e->only(['status', 'final_score', 'final_letter', 'grade_points', 'credits']), $by);
                $result['finalized']++;
            }
        });

        return $result;
    }

    /** Reopen one saved result (e.g. after a grading mistake). The reason is kept in the audit log. */
    public function reopen(Enrollment $enrollment, User $by, string $reason): void
    {
        $old = $enrollment->only(['final_score', 'final_letter', 'grade_points', 'credits', 'result_finalized_at']);
        $enrollment->update([
            'final_score' => null, 'final_letter' => null, 'grade_points' => null, 'credits' => null,
            'result_finalized_at' => null, 'result_finalized_by' => null,
        ]);
        AuditLog::record('result.reopened', $enrollment, "Reopened result of enrollment #{$enrollment->enrollment_id}: {$reason}", $old, null, $by);
    }
}
