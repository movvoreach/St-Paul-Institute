<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StudentService
{
    /** @param  \Illuminate\Support\Collection|null  $courseIds  only students enrolled in these courses (null = everyone) */
    public function getAll(?string $search = null, ?\Illuminate\Support\Collection $courseIds = null): Collection
    {
        return Student::search($search)
            ->notArchived()
            ->when($courseIds !== null, fn ($q) => $q->whereIn('student_id',
                \App\Models\Enrollment::whereIn('course_id', $courseIds)->select('student_id')))
            ->latest('student_id')
            ->get();
    }

    public function create(array $data): Student
    {
        return Student::create([
            'student_code' => $this->generateCode(),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'first_name_latin' => $data['first_name_latin'] ?? null,
            'last_name_latin' => $data['last_name_latin'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => $data['status'] ?? 'active',
            'department_id' => $data['department_id'] ?? null,
            'year_level' => $data['year_level'] ?? null,
            'admission_year_id' => $data['admission_year_id'] ?? null,
        ]);
    }

    public function update(Student $student, array $data): bool
    {
        return $student->update([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'first_name_latin' => $data['first_name_latin'] ?? null,
            'last_name_latin' => $data['last_name_latin'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => $data['status'] ?? 'active',
            'department_id' => $data['department_id'] ?? null,
            'admission_year_id' => $data['admission_year_id'] ?? null,
        ] + $this->yearLevelChange($student, $data));
    }

    /**
     * Setting a first year level is a plain edit; changing an existing one is recorded
     * in the promotion history so no change goes unseen.
     */
    private function yearLevelChange(Student $student, array $data): array
    {
        $new = isset($data['year_level']) && $data['year_level'] !== '' ? (int) $data['year_level'] : null;
        $old = $student->year_level !== null ? (int) $student->year_level : null;
        if ($new === $old) {
            return [];
        }
        if ($old !== null && $new !== null) {
            \App\Models\StudentPromotion::create([
                'student_id' => $student->student_id, 'from_level' => $old, 'to_level' => $new,
                'note' => 'Changed on the student form', 'promoted_by' => auth()->id(),
            ]);
        }

        return ['year_level' => $new];
    }

    /**
     * Students are never deleted: archiving keeps every enrollment, attendance record,
     * submission and result, and closes the linked student login.
     */
    public function archive(Student $student, ?User $by = null): void
    {
        if ($student->isArchived()) {
            return;
        }

        DB::transaction(function () use ($student, $by) {
            $student->forceFill(['archived_at' => now(), 'archived_by' => $by?->id])->save();
            $user = $student->email ? User::where('email', $student->email)->first() : null;
            if ($user && ! $user->isStaff()) {
                $user->archive();
            }
            AuditLog::record('student.archived', $student, "Archived {$student->student_code} {$student->full_name}", by: $by);
        });
    }

    public function restore(Student $student, ?User $by = null): void
    {
        if (! $student->isArchived()) {
            return;
        }

        DB::transaction(function () use ($student, $by) {
            $student->forceFill(['archived_at' => null, 'archived_by' => null])->save();
            $user = $student->email ? User::where('email', $student->email)->first() : null;
            if ($user && $user->account_status === User::ACCOUNT_ARCHIVED) {
                $user->activate();
            }
            AuditLog::record('student.restored', $student, "Restored {$student->student_code} {$student->full_name}", by: $by);
        });
    }

    public function generateCode(): string
    {
        $nextId = (int) Student::max('student_id') + 1;

        do {
            $code = 'STU-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
            $nextId++;
        } while (Student::where('student_code', $code)->exists());

        return $code;
    }
}
