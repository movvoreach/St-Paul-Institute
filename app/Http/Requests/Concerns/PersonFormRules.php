<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation shared by the teacher and student create / edit forms.
 *
 * A teacher or student record is linked to a login (users row) by email, so:
 *  - "create_account" needs an email that no user has yet, plus a password;
 *  - changing the email of a person who already has a login must not
 *    collide with another user's email (the login moves with it).
 */
trait PersonFormRules
{
    protected function prepareForValidation(): void
    {
        $email = trim((string) $this->input('email'));

        $this->merge([
            'email' => $email === '' ? null : mb_strtolower($email),
            'phone' => $this->filled('phone') ? preg_replace('/\s+/', ' ', trim((string) $this->input('phone'))) : null,
            'create_account' => $this->boolean('create_account'),
        ]);
    }

    /**
     * @param  string  $table  'teachers' or 'students'
     * @param  string  $key  primary key column of that table
     * @param  array  $extra  rules for the fields only this form has
     */
    protected function personRules(string $table, string $key, ?Model $record, array $extra = []): array
    {
        $linkedUser = $record?->email ? User::where('email', $record->email)->first() : null;
        $creatingAccount = $this->boolean('create_account') && ! $linkedUser;

        $emailRules = [
            $creatingAccount ? 'required' : 'nullable',
            'email', 'max:150',
            Rule::unique($table, 'email')->ignore($record?->getKey(), $key),
        ];

        if ($creatingAccount || $linkedUser) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($linkedUser?->id);
        }

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'first_name_latin' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z][A-Za-z\s\'.-]*$/'],
            'last_name_latin' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z][A-Za-z\s\'.-]*$/'],
            'gender' => ['nullable', Rule::in(['Male', 'Female'])],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s-]{6,}$/'],
            'email' => $emailRules,
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'address' => ['nullable', 'string', 'max:500'],
            'create_account' => ['boolean'],
            'password' => [Rule::requiredIf($creatingAccount), 'nullable', Password::min(8)->letters()->numbers()],
        ] + $extra;
    }

    public function messages(): array
    {
        return [
            'first_name.required' => __('សូមបញ្ចូលនាមខ្លួនជាភាសាខ្មែរ។'),
            'first_name_latin.required' => __('សូមបញ្ចូលនាមខ្លួនជាអក្សរឡាតាំង។'),
            'first_name_latin.regex' => __('ឈ្មោះឡាតាំងប្រើបានតែអក្សរ A-Z។'),
            'last_name_latin.regex' => __('ឈ្មោះឡាតាំងប្រើបានតែអក្សរ A-Z។'),
            'phone.regex' => __('លេខទូរស័ព្ទមិនត្រឹមត្រូវ (ឧ. 012 345 678)។'),
            'email.required' => __('ត្រូវការអ៊ីមែល ដើម្បីបង្កើតគណនីចូលប្រព័ន្ធ។'),
            'email.email' => __('ទម្រង់អ៊ីមែលមិនត្រឹមត្រូវ។'),
            'email.unique' => __('អ៊ីមែលនេះត្រូវបានប្រើរួចហើយ។'),
            'hire_date.before_or_equal' => __('ថ្ងៃចូលធ្វើការមិនអាចនៅថ្ងៃអនាគតទេ។'),
            'date_of_birth.before' => __('ថ្ងៃខែឆ្នាំកំណើតត្រូវតែមុនថ្ងៃនេះ។'),
            'date_of_birth.after' => __('ថ្ងៃខែឆ្នាំកំណើតមិនត្រឹមត្រូវទេ។'),
            'password.required' => __('សូមបញ្ចូលលេខសម្ងាត់សម្រាប់គណនីថ្មី។'),
            'password.min' => __('លេខសម្ងាត់ត្រូវមានយ៉ាងតិច ៨ តួ។'),
            'password.letters' => __('លេខសម្ងាត់ត្រូវមានអក្សរ។'),
            'password.numbers' => __('លេខសម្ងាត់ត្រូវមានលេខ។'),
            'gender.in' => __('សូមជ្រើសរើសភេទឲ្យបានត្រឹមត្រូវ។'),
            'status.in' => __('សូមជ្រើសរើសស្ថានភាពឲ្យបានត្រឹមត្រូវ។'),
        ];
    }
}
