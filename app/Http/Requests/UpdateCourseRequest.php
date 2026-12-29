<?php

namespace App\Http\Requests;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    use ScopesCourseAccess;

    /** Teachers may update only the courses they manage. */
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course && $this->user() && $this->canOpenCourse($this->user(), (int) $course->course_id);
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
        ];
    }
}
