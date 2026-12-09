<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PersonFormRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherRequest extends FormRequest
{
    use PersonFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->personRules('teachers', 'teacher_id', null, [
            'specialization' => ['nullable', 'string', 'max:150'],
            'hire_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
    }
}
