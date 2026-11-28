<?php

namespace App\Http\Controllers\Api\Profile;

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

/**
 * The signed-in user's own profile: every role (student, teacher, admin) can
 * view it, edit their names, change their password and upload a photo.
 */
class ProfileApiController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'first_name_latin' => ['nullable', 'string', 'max:100'],
            'last_name_latin' => ['nullable', 'string', 'max:100'],
        ]);
        $latin = trim(($v['first_name_latin'] ?? '').' '.($v['last_name_latin'] ?? ''));
        $khmer = trim($v['first_name'].' '.($v['last_name'] ?? ''));
        $user->update($v + ['name' => $latin && $latin !== $khmer ? "{$khmer} ({$latin})" : $khmer]);

        // Keep the linked student/teacher record in sync (matched by email).
        $names = array_intersect_key($v, array_flip(['first_name', 'last_name', 'first_name_latin', 'last_name_latin']));
        Student::where('email', $user->email)->update($names);
        Teacher::where('email', $user->email)->update($names);

        return response()->json(['message' => 'Profile updated.'] + $this->payload($user->fresh()));
    }

    public function password(Request $request): JsonResponse
    {
        $user = $request->user();
        $v = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        if (! Hash::check($v['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Your current password is not correct.',
                'errors' => ['current_password' => ['Your current password is not correct.']],
            ], 422);
        }
        $user->update(['password' => Hash::make($v['password'])]);
        // Sign out other devices; keep this one.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();

        return response()->json(['message' => 'Password changed.']);
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,heic', 'max:5120']]);
        $user = $request->user();
        $old = $user->avatar_path;
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_path' => $path]);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return response()->json(['message' => 'Photo updated.'] + $this->payload($user->fresh()));
    }

    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return response()->json(['message' => 'Photo removed.'] + $this->payload($user->fresh()));
    }

    /** Same shape as the login/me responses, plus profile fields. */
    public static function payload(User $user): array
    {
        $user->loadMissing('roles.permissions');

        return [
            'user' => array_merge($user->only(['id', 'name', 'email', 'first_name', 'last_name', 'first_name_latin', 'last_name_latin']), [
                'role' => AuthController::primaryRole($user),
                'avatar_url' => $user->avatar_url,
            ]),
            'roles' => $user->roles->pluck('slug')->values(),
            'permissions' => $user->roles->flatMap->permissions->pluck('slug')->unique()->values(),
        ];
    }
}
