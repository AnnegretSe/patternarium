<?php

namespace App\Http\Middleware;

use App\Support\Login;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the optional login is on, every web request (pages, files, Livewire actions)
 * needs a signed-in person. Without the login nothing changes.
 */
class RequireLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() || $request->routeIs('login', 'login.store') || ! Login::enabled()) {
            return $next($request);
        }

        // Livewire answers 419 with "page expired, reload?"; the reload then lands on the sign-in page.
        if ($request->hasHeader('X-Livewire')) {
            abort(419);
        }

        if ($request->expectsJson()) {
            abort(401);
        }

        return redirect()->guest(route('login'));
    }
}
