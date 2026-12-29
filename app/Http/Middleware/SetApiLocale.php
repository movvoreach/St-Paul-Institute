<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers the student website in the language picked there. The site sends exactly "km" or "en";
 * a browser's own list ("en-US,en;q=0.9") is ignored, so other API clients keep the default.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->header('Accept-Language');

        if (is_string($locale) && isset(SetLocale::LOCALES[$locale])) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
