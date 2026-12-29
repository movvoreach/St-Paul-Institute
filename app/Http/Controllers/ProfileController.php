<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = Auth::user();

        // Browsers signed in to this admin (SESSION_DRIVER=database), newest first.
        $sessions = config('session.driver') === 'database'
            ? DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
                ->map(fn ($s) => (object) [
                    'ip' => $s->ip_address,
                    'agent' => self::describeAgent((string) $s->user_agent),
                    'last_active' => \Carbon\Carbon::createFromTimestamp($s->last_activity),
                    'current' => $s->id === $request->session()->getId(),
                ])
            : collect();

        $appTokens = $user->tokens()->count();

        // The user's permissions, grouped the same way as the Roles page.
        $granted = $user->permissions();
        $permissionGroups = collect(config('lms_permissions.permissions', []))
            ->map(fn ($slugs) => array_values(array_intersect($slugs, $granted)))
            ->filter(fn ($slugs) => count($slugs) > 0);

        return view('profile.edit', compact('user', 'sessions', 'appTokens', 'permissionGroups', 'granted'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $emailChanging = strcasecmp((string) $request->input('email'), (string) $user->email) !== 0;

        $validated = $request->validateWithBag('profile', [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'first_name_latin' => ['required', 'string', 'max:100'],
            'last_name_latin' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            // Changing the sign-in email needs the current password.
            'current_password' => [Rule::requiredIf($emailChanging), 'nullable', 'current_password'],
        ], [
            'current_password.required' => __('សូមបញ្ចូលលេខសម្ងាត់បច្ចុប្បន្ន ដើម្បីប្តូរអ៊ីមែល។'),
            'current_password.current_password' => __('លេខសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ។'),
        ]);

        $khmerName = trim($validated['first_name'].' '.($validated['last_name'] ?? ''));
        $latinName = trim($validated['first_name_latin'].' '.($validated['last_name_latin'] ?? ''));

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'] ?? null;
        $user->first_name_latin = $validated['first_name_latin'];
        $user->last_name_latin = $validated['last_name_latin'] ?? null;
        $user->name = $khmerName ?: $latinName;

        if ($emailChanging) {
            $user->email = $validated['email'];
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('success', __('ប្រវត្តិរូបរបស់អ្នកត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ។'));
    }

    public function password(Request $request)
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required' => __('សូមបញ្ចូលលេខសម្ងាត់បច្ចុប្បន្ន។'),
            'current_password.current_password' => __('លេខសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវទេ។'),
            'password.required' => __('សូមបញ្ចូលលេខសម្ងាត់ថ្មី។'),
            'password.confirmed' => __('ការបញ្ជាក់លេខសម្ងាត់មិនដូចគ្នាទេ។'),
            'password.different' => __('លេខសម្ងាត់ថ្មីត្រូវតែខុសពីលេខសម្ងាត់បច្ចុប្បន្ន។'),
        ]);

        $user = Auth::user();
        $user->password = Hash::make($request->input('password'));
        $user->save();

        // A new password signs out every other browser and the mobile app.
        $this->endOtherSessions($request);
        $user->tokens()->delete();

        return redirect()->route('profile.edit', ['tab' => 'security'])
            ->with('success', __('លេខសម្ងាត់ត្រូវបានផ្លាស់ប្តូរ។ ឧបករណ៍ផ្សេងទៀតត្រូវបានចាកចេញដោយស្វ័យប្រវត្តិ។'));
    }

    public function avatar(Request $request)
    {
        $request->validateWithBag('avatar', [
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'avatar.required' => __('សូមជ្រើសរើសរូបភាព។'),
            'avatar.image' => __('ឯកសារត្រូវតែជារូបភាព (JPG, PNG, WEBP)។'),
            'avatar.mimes' => __('ឯកសារត្រូវតែជារូបភាព (JPG, PNG, WEBP)។'),
            'avatar.max' => __('រូបភាពមិនអាចធំជាង 5MB ទេ។'),
        ]);

        $user = Auth::user();
        $old = $user->avatar_path;
        $user->update(['avatar_path' => $request->file('avatar')->store('avatars', 'public')]);

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return redirect()->route('profile.edit')->with('success', __('រូបភាពប្រវត្តិរូបត្រូវបានធ្វើបច្ចុប្បន្នភាព។'));
    }

    public function destroyAvatar()
    {
        $user = Auth::user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return redirect()->route('profile.edit')->with('success', __('រូបភាពប្រវត្តិរូបត្រូវបានលុប។'));
    }

    /** Sign out every other browser and app, after confirming the password. */
    public function destroySessions(Request $request)
    {
        $request->validateWithBag('sessions', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => __('សូមបញ្ចូលលេខសម្ងាត់ ដើម្បីបញ្ជាក់។'),
            'password.current_password' => __('លេខសម្ងាត់មិនត្រឹមត្រូវទេ។'),
        ]);

        $ended = $this->endOtherSessions($request);
        $tokens = Auth::user()->tokens()->delete();

        return redirect()->route('profile.edit', ['tab' => 'security'])
            ->with('success', __('បានចាកចេញពីឧបករណ៍ផ្សេងទៀត (:ended កម្មវិធីរុករក, :tokens កម្មវិធីទូរស័ព្ទ)។', ['ended' => $ended, 'tokens' => $tokens]));
    }

    private function endOtherSessions(Request $request): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', Auth::id())
            ->where('id', '!=', $request->session()->getId())
            ->delete();
    }

    /** "Chrome on Windows" from a user-agent string - good enough for a device list. */
    private static function describeAgent(string $agent): array
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            $agent === '' => 'Unknown',
            default => 'Browser',
        };

        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        $mobile = in_array($platform, ['Android', 'iOS'], true);

        return ['browser' => $browser, 'platform' => $platform, 'icon' => $mobile ? 'fa-mobile-alt' : 'fa-desktop'];
    }
}
