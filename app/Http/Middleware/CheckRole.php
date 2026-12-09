<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasRole($roles), Response::HTTP_FORBIDDEN);

        // A session that outlived an archive / pending state is closed here.
        if (! $user->isActiveAccount()) {
            if ($request->hasSession()) {
                auth()->guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            abort(Response::HTTP_FORBIDDEN, $user->inactiveAccountMessage());
        }

        return $next($request);
    }
}
