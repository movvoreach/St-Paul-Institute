<?php

namespace App\Http\Controllers\Api\Authorization;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserRoleApiController extends Controller
{
    use ScopesCourseAccess;

    public function index(User $user)
    {
        return RoleResource::collection($user->roles()->with('permissions')->get());
    }

    public function store(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles' => ['required', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $this->guardSuperAdminTarget($request->user(), $user);
        $this->guardRoleChange($request->user(), $validated['roles']);

        $user->roles()->syncWithoutDetaching($validated['roles']);

        return RoleResource::collection($user->roles()->with('permissions')->get());
    }

    public function destroy(Request $request, User $user, Role $role)
    {
        $this->guardSuperAdminTarget($request->user(), $user);
        $this->guardRoleChange($request->user(), [$role->id]);

        $user->roles()->detach($role->id);

        return response()->noContent();
    }
}
