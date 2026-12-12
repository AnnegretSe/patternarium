{{-- Sign-in like Jellyfin (release 2, SPEC: Login und Personen): pick your tile, then the password. --}}
@php($theme = \App\Enums\Theme::fromCookie(\App\Support\Preferences::get(\App\Enums\Theme::COOKIE)))
@php($preselected = old('user_id', $people->count() === 1 ? $people->first()->id : null))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $theme->value }}" data-texture="{{ \App\Support\PaperTexture::enabled() ? 'on' : 'off' }}" data-style="{{ \App\Enums\DesignStyle::current()->value }}">
<head>
    @include('layouts.partials.head', ['title' => __('auth.title')])
</head>
<body class="min-h-screen antialiased">
    <main
        id="main"
        class="mx-auto flex min-h-screen max-w-3xl flex-col items-center justify-center px-6 py-12"
        x-data="{ selected: @js($preselected === null ? null : (int) $preselected), names: @js($people->pluck('name', 'id')) }"
    >
        <x-icons.sewing-machine-classic class="logo-machine h-20 w-auto text-brass" />
        <x-icons.spool-logo class="logo-spool h-16 w-auto text-copper" />
        <x-icons.yarn-ball-logo class="logo-yarn h-20 w-auto text-copper" />
        <p class="mt-2 font-serif text-4xl">{{ __('layout.app_name') }}</p>
        <h1 class="mt-6 text-3xl" x-show="selected === null">{{ __('auth.choose') }}</h1>

        <ul class="mt-8 flex flex-wrap justify-center gap-6" x-show="selected === null" @if ($preselected !== null) x-cloak @endif>
            @foreach ($people as $person)
                <li>
                    <button
                        type="button"
                        data-person-tile
                        class="frame-brass flex w-36 flex-col items-center gap-3 rounded-md bg-surface p-4 hover:ring-2 hover:ring-copper"
                        x-on:click="selected = {{ $person->id }}; $nextTick(() => $refs.password.focus())"
                        aria-label="{{ __('auth.sign_in_as', ['name' => $person->name]) }}"
                    >
                        <span class="flex size-20 items-center justify-center rounded-full bg-brass font-serif text-4xl font-bold text-on-brass" aria-hidden="true">{{ $person->initial() }}</span>
                        <span class="font-semibold break-all">{{ $person->name }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="frame-double mt-8 w-full max-w-sm rounded-md bg-surface p-6"
            x-show="selected !== null"
            @if ($preselected === null) x-cloak @endif
        >
            @csrf
            <input type="hidden" name="user_id" x-bind:value="selected" value="{{ $preselected }}">

            <h1 class="text-2xl" x-text="names[selected] ?? ''">{{ $preselected !== null ? $people->firstWhere('id', (int) $preselected)?->name : '' }}</h1>

            <label for="password" class="mt-4 block font-semibold">{{ __('auth.password') }}</label>
            <input
                id="password"
                type="password"
                name="password"
                x-ref="password"
                required
                autocomplete="current-password"
                @if ($preselected !== null) autofocus @endif
                class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <p id="password-error" class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
            @error('user_id')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror

            <label class="mt-4 flex items-center gap-2">
                <input type="checkbox" name="remember" value="1" @checked(old('remember', old('_token') === null ? '1' : null)) class="size-4 accent-patina">
                {{ __('auth.remember') }}
            </label>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                    {{ __('auth.submit') }}
                </button>
                @if ($people->count() > 1)
                    <button type="button" class="text-patina underline-offset-4 hover:underline" x-on:click="selected = null">
                        {{ __('auth.other_person') }}
                    </button>
                @endif
            </div>
        </form>
    </main>

    @livewireScripts
</body>
</html>
