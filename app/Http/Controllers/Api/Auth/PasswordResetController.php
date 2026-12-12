<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\TemporaryPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * "Forgot password" for the web portal. sendTemporaryPassword() emails a new password
 * (the flow the portal uses); reset() still accepts the older emailed-link tokens.
 */
class PasswordResetController extends Controller
{
    /**
     * "Forgot password": give the account a new random password, email it, and make the
     * user choose their own at the next sign-in (must_change_password).
     */
    public function sendTemporaryPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = strtolower(trim($request->input('email')));

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // One new password per account every few minutes, so nobody can keep resetting
        // someone else's password and lock them out.
        if ($user && $user->isActiveAccount() && Cache::add('temp-password:'.$user->id, true, now()->addMinutes(self::COOLDOWN_MINUTES))) {
            $password = self::generatePassword();
            try {
                // If the email cannot be sent, the old password stays.
                DB::transaction(function () use ($user, $password) {
                    $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
                    $user->tokens()->delete(); // sign out every device that used the old password
                    $user->notify(new TemporaryPasswordNotification($password));
                });
            } catch (\Throwable $e) {
                Cache::forget('temp-password:'.$user->id);
                report($e);

                return response()->json(['message' => 'We could not send the email right now. Please try again later.'], 503);
            }
        }

        // Same answer whether or not the email exists, so accounts can't be discovered.
        return response()->json([
            'message' => 'If an account exists for that email, a new password has been sent to it.',
        ]);
    }

    private const COOLDOWN_MINUTES = 5;

    /**
     * 12 letters and digits, e.g. "Kx7mQ2pa9Lrt". No dashes, so a double-click or long-press in
     * an email app selects the whole thing; skips look-alikes such as 0/O and 1/l/I.
     */
    public static function generatePassword(): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $chars = '';
        for ($i = 0; $i < 12; $i++) {
            $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $chars;
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'must_change_password' => false])->save();
                // Sign out every device that used the old password.
                $user->tokens()->delete();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'This reset link is invalid or has expired. Please request a new one.',
                'errors' => ['email' => [__($status)]],
            ], 422);
        }

        return response()->json(['message' => 'Your password has been reset. You can sign in now.']);
    }
}
