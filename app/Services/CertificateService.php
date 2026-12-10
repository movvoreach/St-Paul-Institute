<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Course-completion certificates.
 * Eligible = the enrolment is marked completed, or the student finished every visible lesson.
 * Issued once per student and course; never deleted, only revoked / reinstated.
 */
class CertificateService
{
    /** ['eligible' => bool, 'completed' => int, 'total' => int, 'completed_at' => ?Carbon] */
    public function eligibility(Enrollment $enrollment): array
    {
        $course = $enrollment->course;
        $student = $enrollment->student;
        if (! $course || ! $student || $enrollment->status === 'dropped' || ! $course->isApproved()) {
            return ['eligible' => false, 'completed' => 0, 'total' => 0, 'completed_at' => null];
        }

        $lessonIds = $course->lessons()->where('visibility', 'visible')->pluck('content_lesson_id');
        $user = $student->email ? User::where('email', $student->email)->first() : null;
        $done = $user
            ? LessonProgress::where('user_id', $user->id)->whereIn('content_lesson_id', $lessonIds)->where('status', 'completed')
            : null;
        $completed = $done ? (clone $done)->count() : 0;
        $finishedAt = $done ? (clone $done)->max('completed_at') : null;

        $eligible = $enrollment->status === 'completed' || ($lessonIds->count() > 0 && $completed >= $lessonIds->count());

        return [
            'eligible' => $eligible,
            'completed' => $enrollment->status === 'completed' ? $lessonIds->count() : $completed,
            'total' => $lessonIds->count(),
            'completed_at' => $eligible ? Carbon::parse($finishedAt ?? $enrollment->updated_at ?? now()) : null,
        ];
    }

    /** Issue (or return the existing) certificate for an eligible enrolment; null when not eligible. */
    public function issue(Enrollment $enrollment, ?User $by = null): ?Certificate
    {
        $existing = Certificate::where('student_id', $enrollment->student_id)->where('course_id', $enrollment->course_id)->first();
        if ($existing) {
            return $existing;
        }
        $check = $this->eligibility($enrollment);
        if (! $check['eligible']) {
            return null;
        }

        return DB::transaction(function () use ($enrollment, $check, $by) {
            $student = $enrollment->student;
            $course = $enrollment->course;
            $user = User::where('email', $student->email)->first();
            $latin = trim(($user?->first_name_latin ?? '').' '.($user?->last_name_latin ?? ''));

            $certificate = Certificate::create([
                'certificate_no' => Certificate::nextNumber(),
                'verification_code' => Certificate::newVerificationCode(),
                'student_id' => $student->student_id,
                'course_id' => $course->course_id,
                'enrollment_id' => $enrollment->enrollment_id,
                'user_id' => $user?->id,
                'student_name' => trim($student->latin_name) ?: ($latin ?: (trim($student->full_name) ?: (string) $user?->name)),
                'student_code' => $student->student_code,
                'course_code' => $course->course_code,
                'course_name' => $course->course_name,
                'lessons_completed' => $check['completed'],
                'completed_at' => $check['completed_at'],
                'issued_at' => now(),
                'issued_by' => $by?->id,
                'status' => 'valid',
            ]);
            AuditLog::record('certificate.issued', $certificate, "Issued {$certificate->certificate_no} to {$certificate->student_code} for {$certificate->course_code}", by: $by);

            return $certificate;
        });
    }

    /** Issue any certificates a student has earned; returns all of their certificates. */
    public function syncForStudent(Student $student): Collection
    {
        Enrollment::with(['course', 'student'])->where('student_id', $student->student_id)
            ->whereNotIn('course_id', Certificate::where('student_id', $student->student_id)->pluck('course_id'))
            ->get()
            ->each(fn (Enrollment $e) => $this->issue($e));

        return Certificate::where('student_id', $student->student_id)->orderByDesc('issued_at')->get();
    }

    public function revoke(Certificate $certificate, User $by, string $reason): void
    {
        $certificate->update(['status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $by->id, 'revoke_reason' => $reason]);
        AuditLog::record('certificate.revoked', $certificate, "Revoked {$certificate->certificate_no}: {$reason}", ['status' => 'valid'], ['status' => 'revoked'], $by);
    }

    public function reinstate(Certificate $certificate, User $by): void
    {
        $certificate->update(['status' => 'valid', 'revoked_at' => null, 'revoked_by' => null, 'revoke_reason' => null]);
        AuditLog::record('certificate.reinstated', $certificate, "Reinstated {$certificate->certificate_no}", ['status' => 'revoked'], ['status' => 'valid'], $by);
    }
}
