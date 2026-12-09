<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

/**
 * Teachers and students are linked to their login (users row) by email.
 * These helpers create that login from the admin form and keep it in step.
 */
trait ManagesPersonLogin
{
    /** Only staff who may create users get the "create login" option. */
    protected function canCreateLogin(): bool
    {
        return (bool) auth()->user()?->hasPermission('users.create');
    }

    protected function linkedUser(Model $person): ?User
    {
        return $person->email ? User::where('email', $person->email)->first() : null;
    }

    protected function createLogin(Model $person, string $password, string $roleSlug): User
    {
        $user = User::create([
            'first_name' => $person->first_name,
            'last_name' => $person->last_name,
            'first_name_latin' => $person->first_name_latin,
            'last_name_latin' => $person->last_name_latin,
            'name' => trim($person->first_name.' '.$person->last_name),
            'email' => $person->email,
            'password' => Hash::make($password),
        ]);

        $user->roles()->sync([Role::where('slug', $roleSlug)->firstOrFail()->id]);

        return $user;
    }

    /** Copy names (and a changed email) from the record onto its existing login. */
    protected function syncLogin(Model $person, User $user): void
    {
        $user->fill([
            'first_name' => $person->first_name,
            'last_name' => $person->last_name,
            'first_name_latin' => $person->first_name_latin,
            'last_name_latin' => $person->last_name_latin,
        ]);

        if ($person->email && $person->email !== $user->email) {
            $user->email = $person->email;
            $user->email_verified_at = null;
        }

        $user->save();
    }
}
