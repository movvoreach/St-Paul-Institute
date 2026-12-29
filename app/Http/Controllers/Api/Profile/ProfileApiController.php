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
        $user = $request->user();
        return response()->json($this->payload($user) + ['education' => $user->student_profile ?? (object) []]);
    }

    public function education(Request $request, string $section): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->roles->contains('slug', 'student'), 403);
        $fields = [
            'academics' => ['institution', 'degree', 'major', 'year'],
            'languages' => ['native_language', 'other_languages'],
            'tests' => ['gre', 'gmat'],
            'internships' => ['organization', 'position', 'period', 'description'],
            'experience' => ['employer', 'position', 'period', 'description'],
        ];
        abort_unless(isset($fields[$section]), 404);
        $rules = array_fill_keys($fields[$section], 'present|nullable|string|max:150');
        if (isset($rules['year'])) {
            $rules['year'] = 'present|nullable|digits:4';
        }
        if (isset($rules['description'])) {
            $rules['description'] = 'present|nullable|string|max:2000';
        }
        $values = $request->validate($rules);
        $user->forceFill(["student_profile->{$section}" => $values])->save();

        return response()->json($values);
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
        // Right after signing in with an emailed temporary password, the user has just proved
        // they know it, so they are not asked for it a second time.
        $forced = (bool) $user->must_change_password;
        $v = $request->validate([
            'current_password' => [$forced ? 'nullable' : 'required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        if ($forced && Hash::check($v['password'], $user->password)) {
            return response()->json([
                'message' => 'Choose a new password, not the temporary one from the email.',
                'errors' => ['password' => ['Choose a new password, not the temporary one from the email.']],
            ], 422);
        }
        if (! $forced && ! Hash::check($v['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Your current password is not correct.',
                'errors' => ['current_password' => ['Your current password is not correct.']],
            ], 422);
        }
        $user->forceFill(['password' => Hash::make($v['password']), 'must_change_password' => false])->save();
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
                'must_change_password' => (bool) $user->must_change_password,
            ]),
            'roles' => $user->roles->pluck('slug')->values(),
            'permissions' => $user->roles->flatMap->permissions->pluck('slug')->unique()->values(),
        ];
    }
}
