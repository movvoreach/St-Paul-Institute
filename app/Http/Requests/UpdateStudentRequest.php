<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PersonFormRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    use PersonFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->personRules('students', 'student_id', $this->route('student'), [
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'department_id' => ['nullable', 'integer', 'exists:departments,department_id'],
            'year_level' => ['nullable', 'integer', 'between:1,5'],
            'admission_year_id' => ['nullable', 'integer', 'exists:academic_years,academic_year_id'],
        ]);
    }
}
