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
        $request->validate(['account' => ['nullable', 'in:active,pending,archived']]);
        $account = $request->input('account');
        $users = $this->userService->getAll()
            ->when($account, fn ($list) => $list->where('account_status', $account))
            ->values();
        $accountCounts = User::query()->selectRaw('account_status, count(*) as n')->groupBy('account_status')->pluck('n', 'account_status');

        return view('users.index', compact('users', 'account', 'accountCounts'));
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

    /** "Delete" archives the account: it can no longer sign in, but nothing it created is lost. */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guardSuperAdminTarget($request->user(), $user);
        abort_if($user->is($request->user()), 422, 'You cannot archive your own account.');

        $this->userService->archive($user, $request->user());

        return redirect()->route('users.index')->with('success', __('បានបិទគណនី :email។ ទិន្នន័យទាំងអស់នៅដដែល ហើយអាចបើកវិញបាន។', ['email' => $user->email]));
    }

    public function restore(Request $request, User $user): RedirectResponse
    {
        $this->guardSuperAdminTarget($request->user(), $user);
        $this->userService->restore($user, $request->user());

        return back()->with('success', __('បានបើកគណនី :email វិញ។', ['email' => $user->email]));
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->account_status === User::ACCOUNT_PENDING, 422, 'This account is not waiting for approval.');
        $this->userService->approve($user, $request->user());

        return back()->with('success', __('បានអនុម័តគណនី :email។ អ្នកប្រើអាចចូលបានហើយ។', ['email' => $user->email]));
    }
}
