<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Links enrollments to an academic year + semester.
 *  - New enrollments get the term that contains their enrollment date (if one exists).
 *  - Old enrollments with no term are never filled in automatically: an admin reviews
 *    them and assigns a term; each assignment is audited.
 */
class EnrollmentTermService
{
    /** The semester whose dates contain the given date, or null. */
    public function semesterFor(Carbon|string|null $date): ?Semester
    {
        if (! $date) {
            return null;
        }
        $day = Carbon::parse($date)->toDateString();

        return Semester::with('academicYear')->whereDate('start_date', '<=', $day)->whereDate('end_date', '>=', $day)
            ->orderByDesc('start_date')->first();
    }

    /** academic_year_id + semester_id for a new enrollment on this date (nulls when no term matches). */
    public function termFor(Carbon|string|null $date): array
    {
        $semester = $this->semesterFor($date);
        $yearId = $semester?->academic_year_id;
        if (! $yearId && $date) {
            $day = Carbon::parse($date)->toDateString();
            $yearId = AcademicYear::whereDate('start_date', '<=', $day)->whereDate('end_date', '>=', $day)->value('academic_year_id');
        }

        return ['academic_year_id' => $yearId, 'semester_id' => $semester?->semester_id];
    }

    /** Enrollments missing a year or a semester. */
    public function needsReview()
    {
        return Enrollment::query()->where(fn ($q) => $q->whereNull('academic_year_id')->orWhereNull('semester_id'));
    }

    /**
     * Assign a semester (and its academic year) to the given enrollments.
     *
     * @return int how many were changed
     */
    public function assign(Collection $enrollmentIds, Semester $semester, User $by, ?string $note = null): int
    {
        return DB::transaction(function () use ($enrollmentIds, $semester, $by, $note) {
            $changed = 0;
            $rows = Enrollment::whereIn('enrollment_id', $enrollmentIds)->lockForUpdate()->get();
            foreach ($rows as $e) {
                $old = ['academic_year_id' => $e->academic_year_id, 'semester_id' => $e->semester_id];
                $new = ['academic_year_id' => $semester->academic_year_id, 'semester_id' => $semester->semester_id];
                if ($old == $new) {
                    continue;
                }
                $e->forceFill($new)->save();
                AuditLog::record('enrollment.term_assigned', $e,
                    'Term set to '.$semester->label.($note ? " — {$note}" : ''), $old, $new, $by);
                $changed++;
            }

            return $changed;
        });
    }
}
