<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_name' => ['required', 'string', 'max:150', Rule::unique('course_categories', 'category_name')->ignore($this->route('course_category'), 'course_category_id')],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['category_name' => trim((string) $this->input('category_name'))]);
    }

    public function messages(): array
    {
        return [
            'category_name.required' => __('សូមបញ្ចូលឈ្មោះប្រភេទវគ្គសិក្សា។'),
            'category_name.max' => __('ឈ្មោះមិនអាចវែងជាង 150 តួអក្សរទេ។'),
            'category_name.unique' => __('ឈ្មោះប្រភេទនេះមានរួចហើយ។ សូមប្រើឈ្មោះផ្សេង។'),
            'description.max' => __('ការពិពណ៌នាមិនអាចវែងជាង 1000 តួអក្សរទេ។'),
        ];
    }
}
