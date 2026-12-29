<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A reply; parent_comment_id must be a published reply in the same thread. */
class StoreDiscussionCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $post = $this->route('discussion');

        return [
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'parent_comment_id' => [
                'nullable', 'integer',
                Rule::exists('discussion_comments', 'discussion_comment_id')
                    ->where('discussion_post_id', $post?->discussion_post_id)
                    ->where('status', 'published')
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'body.required' => __('សូមសរសេរចម្លើយ។ (Write a reply.)'),
            'body.min' => __('ចម្លើយខ្លីពេក។ (The reply is too short.)'),
            'parent_comment_id.exists' => __('មតិដែលអ្នកចង់ឆ្លើយមិនមានទៀតទេ។ (That reply no longer exists.)'),
        ];
    }
}
