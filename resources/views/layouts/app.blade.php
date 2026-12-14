@props(['title' => null])
@php($theme = \App\Enums\Theme::fromCookie(\App\Support\Preferences::get(\App\Enums\Theme::COOKIE)))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme->value }}" data-texture="{{ \App\Support\PaperTexture::enabled() ? 'on' : 'off' }}" data-style="{{ \App\Enums\DesignStyle::current()->value }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body
    class="min-h-screen antialiased"
    x-data
    x-on:theme-changed.window="document.documentElement.dataset.theme = $event.detail.theme"
    x-on:texture-changed.window="document.documentElement.dataset.texture = $event.detail.texture"
    x-on:style-changed.window="document.documentElement.dataset.style = $event.detail.style"
>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:rounded focus:bg-surface focus:px-3 focus:py-2">
        {{ __('layout.skip_to_content') }}
    </a>

    <header class="brass-rail bg-surface">
        <div class="mx-auto flex max-w-7xl items-center gap-4 px-6 py-3">
            <a href="{{ route('library') }}" class="flex items-center gap-2 font-serif text-2xl" wire:navigate>
                <x-icons.sewing-machine-classic class="logo-machine h-8 w-auto text-brass" />
                <x-icons.spool-logo class="logo-spool h-7 w-auto text-copper" />
                <x-icons.yarn-ball-logo class="logo-yarn h-8 w-auto text-copper" />
                {{ __('layout.app_name') }}
            </a>

            <div class="mx-auto">
                <livewire:library-switcher />
            </div>

            <div class="flex items-center gap-2">
                <x-search-button />
                <x-plus-menu />

                <a
                    href="{{ route('help') }}"
                    class="rounded-full p-2 hover:bg-bg"
                    title="{{ __('layout.help') }}"
                    wire:navigate
                >
                    <x-icons.question class="size-6" />
                    <span class="sr-only">{{ __('layout.help') }}</span>
                </a>

                <a
                    href="{{ route('settings') }}"
                    class="rounded-full p-2 hover:bg-bg"
                    title="{{ __('layout.settings') }}"
                    wire:navigate
                >
                    <x-icons.gear class="size-6" />
                    <span class="sr-only">{{ __('layout.settings') }}</span>
                </a>

                {{-- Release 2, ticket 09: only while the optional login is on --}}
                <x-person-menu />
            </div>
        </div>
    </header>

    <main id="main" class="mx-auto max-w-7xl px-6 py-8">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
