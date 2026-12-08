@props(['title' => null])
@php($theme = \App\Enums\Theme::fromCookie(request()->cookie(\App\Enums\Theme::COOKIE)))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme->value }}" data-texture="{{ \App\Support\PaperTexture::enabled() ? 'on' : 'off' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ __('layout.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    class="min-h-screen antialiased"
    x-data
    x-on:theme-changed.window="document.documentElement.dataset.theme = $event.detail.theme"
    x-on:texture-changed.window="document.documentElement.dataset.texture = $event.detail.texture"
>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:rounded focus:bg-surface focus:px-3 focus:py-2">
        {{ __('layout.skip_to_content') }}
    </a>

    <header class="seam border-b-2 bg-surface">
        <div class="mx-auto flex max-w-7xl items-center gap-4 px-6 py-3">
            <a href="{{ route('library') }}" class="font-serif text-xl font-bold tracking-wide" wire:navigate>
                {{ __('layout.app_name') }}
            </a>

            <div class="mx-auto">
                <livewire:library-switcher />
            </div>

            <div class="flex items-center gap-2">
                <x-search-button />
                <x-plus-menu />

                <a
                    href="{{ route('settings') }}"
                    class="rounded-full p-2 hover:bg-bg"
                    title="{{ __('layout.settings') }}"
                    wire:navigate
                >
                    <x-icons.gear class="size-6" />
                    <span class="sr-only">{{ __('layout.settings') }}</span>
                </a>
            </div>
        </div>
    </header>

    <main id="main" class="mx-auto max-w-7xl px-6 py-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
