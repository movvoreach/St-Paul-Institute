<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ចូលប្រព័ន្ធ | វិទ្យាស្ថាន សន្តប៉ូល') }}</title>

    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('backend/dist/css/adminlte.min.css') }}">
    <!-- Custom Font for Khmer -->
    <link rel="stylesheet" href="{{ asset('backend/dist/css/khmer-font.css') }}?v={{ filemtime(public_path('backend/dist/css/khmer-font.css')) }}">

    <style>
        :root {
            --navy: #0a3d63;
            --blue: #0568a0;
            --blue-dark: #045280;
            --ink: #10233a;
            --muted: #526274;
            --line: #cbd5df;
            --danger: #c81e1e;
        }

        body.login-page { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: stretch; justify-content: normal; height: auto; min-height: 100vh; margin: 0; background: #fff; color: var(--ink); font-family: var(--app-font); }

        /* ---- Illustration panel ---- */
        .scene { display: flex; align-items: center; justify-content: center; min-width: 0; margin: 16px 0 16px 16px; padding: 24px; border-radius: 8px;
            background: #1b67a9 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='86.6' height='50'%3E%3Cpath d='M0 25L43.3 0L86.6 25L43.3 50Z' fill='none' stroke='%23fff' stroke-opacity='.1'/%3E%3C/svg%3E"); }
        .scene .art { display: block; width: 100%; max-width: 800px; height: auto; max-height: calc(100vh - 80px); }

        /* ---- School logo and name above the form ---- */
        .brand { display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 36px; }
        .brand img { width: 76px; height: 76px; border-radius: 12px; }
        .brand-school { display: block; color: var(--blue); font-family: var(--brand-font); font-size: 1.3rem; line-height: 1.7; }
        html[lang="en"] .brand-school { font-weight: 700; font-size: 1.4rem; line-height: 1.4; }
        .brand-system { display: block; color: var(--muted); font-size: .95rem; line-height: 1.6; }

        /* ---- Form side ---- */
        .panel { display: flex; flex-direction: column; min-width: 0; padding: 28px 40px; }
        .panel-top { display: flex; justify-content: flex-end; }
        .login-box { width: 100%; max-width: 420px; margin: auto; padding: 24px 0; }

        .field { margin-bottom: 18px; }
        .field label { display: block; margin: 0 0 6px; color: var(--ink); font-size: .92rem; font-weight: 600 !important; }
        .input-wrap { position: relative; }
        .input-wrap .form-control { height: 48px; padding: 0 14px; border: 1px solid var(--line); border-radius: 8px; background: #fff; color: var(--ink); font-size: 1rem; box-shadow: none; transition: border-color .15s ease, box-shadow .15s ease; }
        .input-wrap .form-control::placeholder { color: #64748b; }
        .input-wrap .form-control:hover { border-color: #94a3b3; }
        .input-wrap .form-control:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(5, 104, 160, .2); outline: 0; }
        .input-wrap .form-control.is-invalid { border-color: var(--danger); background-image: none; }
        .input-wrap .form-control.is-invalid:focus { box-shadow: 0 0 0 3px rgba(200, 30, 30, .18); }
        .input-wrap .has-toggle { padding-right: 50px; }
        .error-text { display: block; margin-top: 6px; color: var(--danger); font-size: .88rem; line-height: 1.6; }

        .pw-toggle { position: absolute; top: 4px; right: 4px; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; padding: 0; border: 0; border-radius: 6px; background: transparent; color: #526274; cursor: pointer; }
        .pw-toggle:hover { background: #eef4f9; color: var(--blue-dark); }
        .pw-toggle svg { width: 19px; height: 19px; }
        .pw-toggle .slash { display: none; }
        .pw-toggle[aria-pressed="true"] .slash { display: inline; }

        .form-row-end { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 4px 16px; }
        .form-row-end a { color: var(--blue); font-size: .92rem; font-weight: 500; }
        .remember { display: inline-flex; align-items: center; gap: 9px; min-height: 32px; margin: 0; color: var(--ink); font-size: .92rem; font-weight: 400 !important; cursor: pointer; }
        .remember input { width: 17px; height: 17px; margin: 0; accent-color: var(--blue); }

        .btn-login { display: block; width: 100%; min-height: 48px; margin-top: 18px; border: 0; border-radius: 8px; background: var(--blue); color: #fff; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background .15s ease; }
        .btn-login:hover { background: var(--blue-dark); }
        .btn-login:active { background: var(--navy); }
        .btn-login:disabled { opacity: .75; cursor: wait; }
        :is(.btn-login, .pw-toggle, .demo-btn, .student-note a, .form-row-end a, .remember input):focus-visible { outline: 2px solid var(--blue-dark); outline-offset: 2px; }

        .student-note { margin: 20px 0 0; color: var(--muted); font-size: .92rem; text-align: center; }
        .student-note a { color: var(--blue); font-weight: 600; }

        /* Demo accounts (local machine only) */
        .demo-box { margin-top: 28px; padding-top: 18px; border-top: 1px solid #e3e9ef; }
        .demo-title { margin-bottom: 10px; color: var(--muted); font-size: .85rem; text-align: center; }
        .demo-buttons { display: flex; gap: 10px; }
        .demo-btn { flex: 1; min-height: 40px; border: 1px solid var(--line); border-radius: 8px; background: #fff; color: var(--ink); font-size: .9rem; font-weight: 500; cursor: pointer; }
        .demo-btn:hover { border-color: var(--blue); background: #f1f7fb; color: var(--blue-dark); }

        @media (max-width: 899.98px) {
            body.login-page { display: flex; flex-direction: column; }
            .scene { display: none; }
            .panel { flex: 1; padding: 16px 20px 28px; }
            .login-box { margin: 0 auto; padding: 12px 0 0; }
            .brand { margin-bottom: 24px; }
            .brand img { width: 60px; height: 60px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .btn-login, .input-wrap .form-control { transition: none; }
        }
    </style>
</head>
<body class="login-page">

<div class="scene">@include('auth._illustration')</div>

<main class="panel">
<div class="panel-top">@include('partials.language-switch')</div>

<div class="login-box">
    <h1 class="brand">
        <img src="{{ asset('backend/dist/img/spilogo.png') }}" alt="">
        <span>
            <span class="brand-school">{{ __('វិទ្យាស្ថាន សន្តប៉ូល') }}</span>
            <span class="brand-system">{{ __('ប្រព័ន្ធគ្រប់គ្រងការសិក្សាអនឡាញ') }}</span>
        </span>
    </h1>

    <form action="{{ route('login.post') }}" method="post" id="login-form">
        @csrf
        <div class="field">
            <label for="email">{{ __('អ៊ីមែល') }}</label>
            <div class="input-wrap">
                <input type="email" id="email" name="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email') }}"
                       autocomplete="username" placeholder="{{ __('បញ្ចូលអ៊ីមែល') }}"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                       required autofocus>
            </div>
            @error('email')
                <span class="error-text" id="email-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="field">
            <label for="password">{{ __('លេខសម្ងាត់') }}</label>
            <div class="input-wrap">
                <input type="password" id="password" name="password"
                       class="form-control has-toggle @error('password') is-invalid @enderror"
                       autocomplete="current-password" placeholder="{{ __('បញ្ចូលលេខសម្ងាត់') }}"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                       required>
                <button type="button" class="pw-toggle" id="pw-toggle" aria-label="{{ __('បង្ហាញលេខសម្ងាត់') }}" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <path class="slash" d="M4 4l16 16"></path>
                    </svg>
                </button>
            </div>
            @error('password')
                <span class="error-text" id="password-error" role="alert">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-row-end">
            <label class="remember" for="remember">
                <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                {{ __('ចងចាំខ្ញុំ') }}
            </label>
            <a href="{{ rtrim(config('app.frontend_url'), '/') }}/forgot-password">{{ __('ភ្លេចលេខសម្ងាត់?') }}</a>
        </div>

        <button type="submit" class="btn-login" id="login-submit">{{ __('ចូល') }}</button>
    </form>

    <p class="student-note">
        {{ __('ជានិស្សិត?') }}
        <a href="{{ rtrim(config('app.frontend_url'), '/') }}/login">{{ __('ចូលតាមគេហទំព័រនិស្សិត') }} →</a>
    </p>

    @if(app()->environment('local'))
        {{-- Demo accounts are only shown on a local machine, never in production. --}}
        <div class="demo-box">
            <div class="demo-title">{{ __('គណនីសាកល្បង') }}</div>
            <div class="demo-buttons">
                <button type="button" class="demo-btn" data-email="teacher@example.com">{{ __('គ្រូ') }}</button>
                <button type="button" class="demo-btn" data-email="admin@example.com">{{ __('អ្នកគ្រប់គ្រង') }}</button>
            </div>
        </div>
    @endif
</div>
</main>

<script>
(function () {
    var email = document.getElementById('email');
    var password = document.getElementById('password');
    var toggle = document.getElementById('pw-toggle');
    var form = document.getElementById('login-form');
    var submit = document.getElementById('login-submit');

    toggle.addEventListener('click', function () {
        var show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        toggle.setAttribute('aria-label', show ? @js(__('លាក់លេខសម្ងាត់')) : @js(__('បង្ហាញលេខសម្ងាត់')));
        password.focus();
    });

    /* Prevent double submission */
    form.addEventListener('submit', function () {
        submit.disabled = true;
        submit.textContent = @js(__('កំពុងចូល...'));
    });

    /* Coming back with the browser's Back button must not leave the button disabled */
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) { return; }
        submit.disabled = false;
        submit.textContent = @js(__('ចូល'));
    });

    document.querySelectorAll('.demo-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            email.value = btn.getAttribute('data-email');
            password.value = 'password';
            submit.focus();
        });
    });
})();
</script>

</body>
</html>