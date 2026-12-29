<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Api\Profile\ProfileApiController;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Highest-privilege first: decides which portal the app opens. */
    public const ROLE_PRIORITY = ['super-admin', 'admin', 'course-manager', 'instructor', 'teacher', 'support', 'reviewer', 'student'];

    public static function primaryRole(User $user): string
    {
        $slugs = $user->roles()->pluck('slug');
        foreach (self::ROLE_PRIORITY as $slug) {
            if ($slugs->contains($slug)) {
                return $slug;
            }
        }

        return $slugs->first() ?? 'student';
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Archived or not-yet-approved accounts cannot sign in (checked only after the password,
        // so this does not reveal which e-mail addresses exist).
        if (! $user->isActiveAccount()) {
            return response()->json([
                'message' => $user->inactiveAccountMessage(),
                'account_status' => $user->account_status,
            ], 403);
        }

        return response()->json(['token' => $user->createToken('auth_token')->plainTextToken] + ProfileApiController::payload($user));
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|max:255|confirmed',
        ]);

        // Administrators choose: open sign-up, sign-up that waits for approval, or no sign-up.
        $mode = Setting::registrationMode();
        abort_if($mode === 'closed', 403, __('ការចុះឈ្មោះបើកគណនីដោយខ្លួនឯងត្រូវបានបិទ។ សូមទាក់ទងការិយាល័យសិក្សា។ (Self-registration is closed. Please contact the academic office.)'));

        $user = DB::transaction(function () use ($request, $mode) {
            $user = User::create([
                'name' => $request->name,
                'email' => strtolower($request->email),
                'password' => Hash::make($request->password),
            ]);
            $user->forceFill(['account_status' => $mode === 'approval' ? User::ACCOUNT_PENDING : User::ACCOUNT_ACTIVE])->save();

            if ($studentRole = Role::where('slug', 'student')->first()) {
                $user->roles()->syncWithoutDetaching([$studentRole->id]);
            }
            AuditLog::record('user.registered', $user, "Self-registered {$user->email} ({$mode})", by: $user);

            return $user;
        });

        if ($mode === 'approval') {
            return response()->json([
                'message' => __('បានចុះឈ្មោះ។ គណនីរបស់អ្នកកំពុងរង់ចាំការអនុម័តពីអ្នកគ្រប់គ្រង។ (Registered. Your account is waiting for administrator approval.)'),
                'status' => 'pending_approval',
                'user' => $user->only(['id', 'name', 'email']),
            ], 202);
        }

        return response()->json([
            'message' => 'Registration successful',
            'token' => $user->createToken('auth_token')->plainTextToken,
            'user' => array_merge($user->only(['id', 'name', 'email']), ['role' => 'student']),
            'roles' => $user->roles()->pluck('slug')->values(),
            'permissions' => $user->permissions(),
        ], 201);
    }

    /** Signs out this device, or every device when `all` is true. */
    public function logout(Request $request)
    {
        $everywhere = $request->boolean('all');
        if ($everywhere) {
            $request->user()->tokens()->delete();
        } else {
            $request->user()->currentAccessToken()?->delete();
        }

        return response()->json([
            'message' => $everywhere ? 'Logged out on all devices' : 'Logged out successfully',
        ]);
    }
}
