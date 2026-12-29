<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** The mobile app sends the quiz as a JSON string inside the multipart form. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('quiz'))) {
            $decoded = json_decode($this->input('quiz'), true);
            $this->merge(['quiz' => is_array($decoded) ? $decoded : 'invalid']);
        }
    }

    public function rules(): array
    {
        return [
            'course_category_id' => ['required', 'integer', 'exists:course_categories,course_category_id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,department_id'],
            'level' => ['nullable', 'in:beginner,intermediate,advanced'],
            'course_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            // Optional settings from the mobile "Add Course" form.
            'course_type' => ['nullable', 'in:course,quiz'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,teacher_id'],
            'requirements' => ['nullable', 'string'],
            'outcomes' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_sequential' => ['nullable', 'boolean'],
            'in_app_purchase' => ['nullable', 'boolean'],
            'visibility' => ['nullable', 'in:public,private,university_students'],
            'access_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
            'credits' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'drip_content' => ['nullable', 'boolean'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            // A "quiz" course is created together with its questions.
            'quiz' => ['required_if:course_type,quiz', 'array'],
            'quiz.time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'quiz.pass_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'quiz.due_at' => ['nullable', 'date', 'after:now'],
            'quiz.questions' => ['required_with:quiz', 'array', 'min:1', 'max:100'],
            'quiz.questions.*.question' => ['required', 'string', 'max:2000'],
            'quiz.questions.*.options' => ['required', 'array', 'min:2', 'max:6'],
            'quiz.questions.*.options.*' => ['required', 'string', 'max:500'],
            'quiz.questions.*.correct_index' => ['required', 'integer', 'min:0'],
            'quiz.questions.*.explanation' => ['nullable', 'string', 'max:2000'],
            'quiz.questions.*.points' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'quiz.required_if' => 'Add at least one question to the quiz.',
            'quiz.questions.required_with' => 'Add at least one question to the quiz.',
            'quiz.questions.*.question.required' => 'Every question needs text.',
            'quiz.questions.*.options.min' => 'Every question needs at least 2 answers.',
            'quiz.questions.*.options.*.required' => 'Answers cannot be empty.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) data_get($this->all(), 'quiz.questions', []) as $i => $q) {
                $options = is_array($q['options'] ?? null) ? count($q['options']) : 0;
                if (isset($q['correct_index']) && is_numeric($q['correct_index']) && $q['correct_index'] >= $options) {
                    $validator->errors()->add("quiz.questions.$i.correct_index", 'Question '.($i + 1).': pick which answer is correct.');
                }
            }
        }];
    }
}
