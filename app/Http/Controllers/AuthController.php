<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Brute-force guard: 5 failed tries per email + IP, then a short lockout.
        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => __('ព្យាយាមចូលច្រើនដងពេក។ សូមរង់ចាំ :seconds វិនាទី រួចព្យាយាមម្តងទៀត។', ['seconds' => $seconds]),
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);

            // Archived or not-yet-approved accounts cannot sign in.
            if (! Auth::user()->isActiveAccount()) {
                $message = Auth::user()->inactiveAccountMessage();
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => $message])->onlyInput('email');
            }

            // The web admin is for staff. Students learn on the student website / mobile app.
            if (! Auth::user()->isStaff()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => __('គណនីនេះជាគណនីនិស្សិត។ សូមចូលតាមគេហទំព័រនិស្សិត៖ ').rtrim(config('app.frontend_url'), '/').'/login',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            return redirect()->intended('dashboard');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => __('អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវទេ។'),
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
