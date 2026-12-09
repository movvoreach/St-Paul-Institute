<?php

namespace App\Http\Requests;

use App\Models\DiscussionPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** New forum thread. Whether the user may post in the course is checked by DiscussionPostPolicy::create. */
class StoreDiscussionPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,course_id'],
            'type' => ['required', Rule::in(DiscussionPost::TYPES)],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'content_lesson_id' => [
                'nullable', 'integer',
                Rule::exists('content_lessons', 'content_lesson_id')->where('course_id', $this->input('course_id')),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'សូមជ្រើសរើសវគ្គសិក្សា។ (Choose a course.)',
            'title.required' => 'សូមបញ្ចូលចំណងជើង។ (A title is required.)',
            'title.min' => 'ចំណងជើងត្រូវមានយ៉ាងតិច ៥ តួអក្សរ។ (Title: at least 5 characters.)',
            'body.required' => 'សូមសរសេរខ្លឹមសារ។ (Write your question or message.)',
            'body.min' => 'ខ្លឹមសារត្រូវមានយ៉ាងតិច ១០ តួអក្សរ។ (At least 10 characters.)',
            'content_lesson_id.exists' => 'មេរៀននេះមិននៅក្នុងវគ្គសិក្សាដែលបានជ្រើសទេ។ (That lesson is not in this course.)',
        ];
    }
}
