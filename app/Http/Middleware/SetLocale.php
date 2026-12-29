<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Shows the web admin in the language the user picked (kept in a cookie, so it survives logout). */
class SetLocale
{
    public const COOKIE = 'locale';

    /** Khmer is the source text in the views; lang/en.json holds the English translation. */
    public const LOCALES = ['km' => 'ខ្មែរ', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);

        app()->setLocale(is_string($locale) && isset(self::LOCALES[$locale]) ? $locale : 'km');

        return $next($request);
    }
}
