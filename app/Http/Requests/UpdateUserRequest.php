<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /** Only a Super Admin may change a Super Admin account (email, password, ...). */
    public function authorize(): bool
    {
        $target = $this->route('user');

        return ! ($target instanceof \App\Models\User && $target->hasRole('super-admin'))
            || (bool) $this->user()?->hasRole('super-admin');
    }
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'first_name_latin' => 'required|string|max:100',
            'last_name_latin' => 'nullable|string|max:100',
            'email' => 'required|string|email|max:255|unique:users,email,' . $this->route('user')->id,
            'password' => 'nullable|string|min:8|confirmed',
        ];
    }
}
