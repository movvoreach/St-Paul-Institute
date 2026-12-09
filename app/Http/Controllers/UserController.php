<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesCourseAccess;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    use ScopesCourseAccess;

    public function __construct(private readonly UserService $userService) {}

    public function index(Request $request): View
    {
        $users = $this->userService->getAll();
        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->validated());
        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->guardSuperAdminTarget($request->user(), $user);

        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update($user, $request->validated());
        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardSuperAdminTarget($request->user(), $user);
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');

        $this->userService->delete($user);
        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}
