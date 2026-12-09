<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PersonFormRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTeacherRequest extends FormRequest
{
    use PersonFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->personRules('teachers', 'teacher_id', $this->route('teacher'), [
            'specialization' => ['nullable', 'string', 'max:150'],
            'hire_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
    }
}
