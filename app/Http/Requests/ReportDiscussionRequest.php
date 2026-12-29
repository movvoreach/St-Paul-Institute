<?php

namespace App\Http\Requests;

use App\Models\DiscussionReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportDiscussionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(DiscussionReport::REASONS)],
            'details' => ['nullable', 'required_if:reason,other', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => __('សូមជ្រើសរើសមូលហេតុ។ (Choose a reason.)'),
            'details.required_if' => __('សូមពន្យល់បន្តិច។ (Please explain briefly.)'),
        ];
    }
}
