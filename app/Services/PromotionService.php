<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Student;
use App\Models\StudentPromotion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Moves students to another year level, recording every change in student_promotions.
 * Students without a year level, or already at the target level, are skipped.
 */
class PromotionService
{
    /** @return array{promoted:int, skipped:int} */
    public function promote(Collection $students, int $toLevel, User $by, ?int $academicYearId = null, ?string $note = null): array
    {
        $result = ['promoted' => 0, 'skipped' => 0];

        DB::transaction(function () use ($students, $toLevel, $by, $academicYearId, $note, &$result) {
            foreach ($students as $student) {
                /** @var Student $student */
                $student = Student::whereKey($student->student_id)->lockForUpdate()->first();
                if (! $student || $student->isArchived() || $student->year_level === null || (int) $student->year_level === $toLevel) {
                    $result['skipped']++;

                    continue;
                }
                $from = (int) $student->year_level;
                StudentPromotion::create([
                    'student_id' => $student->student_id, 'from_level' => $from, 'to_level' => $toLevel,
                    'academic_year_id' => $academicYearId, 'note' => $note, 'promoted_by' => $by->id,
                ]);
                $student->update(['year_level' => $toLevel]);
                AuditLog::record('student.promoted', $student, "{$student->student_code}: year {$from} → {$toLevel}", ['year_level' => $from], ['year_level' => $toLevel], $by);
                $result['promoted']++;
            }
        });

        return $result;
    }
}
