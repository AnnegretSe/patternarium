<?php

namespace App\Http\Middleware;

use App\Support\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Response;

/** Applies the language chosen in the settings to every web request, Livewire updates included. */
class SetLanguage
{
    public function handle(Request $request, Closure $next): Response
    {
        $language = Language::fromCookie($request->cookie(Language::COOKIE));
        app()->setLocale($language);
        // File sizes and numbers in the UI language (e.g. "1,5 MB" / "1.5 MB").
        Number::useLocale($language);

        return $next($request);
    }
}
