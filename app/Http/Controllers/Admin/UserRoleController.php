<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserRoleController extends Controller
{
    use ScopesCourseAccess;

    public function edit(User $user)
    {
        return view('admin.users.roles', [
            'user' => $user->load('roles'),
            'roles' => Role::orderBy('name')->get(),
            'selectedRoles' => $user->roles->pluck('id'),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $this->guardSuperAdminTarget($request->user(), $user);
        $new = collect($validated['roles'] ?? []);
        $old = $user->roles->pluck('id');
        // Roles being added or removed (a Super Admin role among them needs a Super Admin).
        $this->guardRoleChange($request->user(), $new->diff($old)->merge($old->diff($new)));

        $user->roles()->sync($new->all());

        return redirect()->route('admin.users.roles.edit', $user)->with('success', __('បានកែប្រែតួនាទីអ្នកប្រើប្រាស់ដោយជោគជ័យ។'));
    }
}
