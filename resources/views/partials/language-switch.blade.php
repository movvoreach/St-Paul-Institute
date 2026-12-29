{{-- Khmer / English dropdown: used in the top bar and on the login page (works without Bootstrap's JS). --}}
@php
    $languages = \App\Http\Middleware\SetLocale::LOCALES;
    $current = app()->getLocale();
    $flag = fn (string $code) => asset("backend/dist/img/flags/{$code}.png");
@endphp
<details class="lang-switch">
    <summary aria-label="ភាសា / Language: {{ $languages[$current] ?? $current }}">
        <img src="{{ $flag($current) }}" alt=""><span class="name">{{ $languages[$current] ?? $current }}</span><span class="caret" aria-hidden="true"></span>
    </summary>
    <form method="POST" action="{{ route('language.switch') }}">
        @csrf
        @foreach ($languages as $code => $name)
            <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" class="{{ $current === $code ? 'is-active' : '' }}" @if ($current === $code) aria-current="true" @endif>
                <img src="{{ $flag($code) }}" alt=""><span>{{ $name }}</span>@if ($current === $code)<span class="tick" aria-hidden="true">✓</span>@endif
            </button>
        @endforeach
    </form>
</details>
@once
<style>
    .lang-switch { position: relative; display: inline-block; text-align: left; }
    .lang-switch summary { display: flex; align-items: center; gap: 8px; min-height: 38px; padding: 4px 10px; border: 1px solid #dbe3ea; border-radius: 8px; background: #fff; color: #374151; font-size: 14px; cursor: pointer; list-style: none; user-select: none; }
    .lang-switch summary::-webkit-details-marker { display: none; }
    .lang-switch summary:hover, .lang-switch[open] summary { background: #f4f7fa; }
    .lang-switch summary:focus-visible, .lang-switch button:focus-visible { outline: 2px solid #0568a0; outline-offset: 1px; }
    .lang-switch img { width: 24px; height: 16px; flex: 0 0 24px; object-fit: cover; border-radius: 2px; box-shadow: 0 0 0 1px rgba(15, 23, 42, .12); }
    .lang-switch .caret { border: 4px solid transparent; border-top-color: #9ca3af; margin-top: 4px; }
    .lang-switch form { position: absolute; top: calc(100% + 6px); right: 0; z-index: 1050; min-width: 160px; margin: 0; padding: 6px; border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; box-shadow: 0 10px 25px rgba(15, 23, 42, .12); }
    .lang-switch button { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 40px; padding: 6px 10px; border: 0; border-radius: 7px; background: transparent; color: #374151; font-size: 14px; text-align: left; cursor: pointer; }
    .lang-switch button:hover { background: #f4f7fa; }
    .lang-switch button.is-active { background: #eef7fc; color: #045280; font-weight: 600; }
    .lang-switch .tick { margin-left: auto; }
    @media (max-width: 575.98px) {
        .school-header .lang-switch .name { display: none; }
        .school-header .lang-switch summary { padding: 4px 8px; }
    }
</style>
<script>
    // Close the language menu on an outside click or Escape.
    document.addEventListener('click', function (event) {
        document.querySelectorAll('.lang-switch[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) { menu.open = false; }
        });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') { return; }
        document.querySelectorAll('.lang-switch[open]').forEach(function (menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
        });
    });
</script>
@endonce
