<?php

use App\Enums\DesignStyle;
use App\Enums\LibraryView;
use App\Enums\Theme;
use App\Enums\TileSize;
use App\Http\Middleware\RequireLogin;
use App\Http\Middleware\SetLanguage;
use App\Support\Language;
use App\Support\PaperTexture;
use App\Support\SelectedLibrary;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // UI preferences only, nothing secret: theme is read before any JavaScript runs to avoid a flash.
        $middleware->encryptCookies(except: [Theme::COOKIE, DesignStyle::COOKIE, SelectedLibrary::COOKIE, TileSize::COOKIE, LibraryView::COOKIE, PaperTexture::COOKIE, Language::COOKIE]);
        $middleware->web(append: [SetLanguage::class, RequireLogin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
