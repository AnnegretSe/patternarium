<div class="mx-auto max-w-xl">
    <h1 class="text-3xl">{{ __('settings.title') }}</h1>

    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6">
        <h2 class="label-plate text-xl">{{ __('settings.appearance.title') }}</h2>

        <fieldset class="mt-4">
            <legend class="font-semibold">{{ __('settings.appearance.style') }}</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($styles as $styleOption)
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass"
                    >
                        <input
                            type="radio"
                            name="style"
                            value="{{ $styleOption->value }}"
                            wire:model.live="style"
                            class="accent-patina"
                        >
                        {{ $styleOption->label() }}
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-sm">{{ __('settings.appearance.style_hint') }}</p>
        </fieldset>

        <fieldset class="mt-6">
            <legend class="font-semibold">{{ __('settings.appearance.theme') }}</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($themes as $themeOption)
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass"
                    >
                        <input
                            type="radio"
                            name="theme"
                            value="{{ $themeOption->value }}"
                            wire:model.live="theme"
                            class="accent-patina"
                        >
                        {{ $themeOption->label() }}
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-sm">{{ __('settings.appearance.hint') }}</p>
        </fieldset>

        <fieldset class="mt-6">
            <legend class="font-semibold">{{ __('settings.appearance.language') }}</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($languages as $languageOption)
                    <label
                        lang="{{ $languageOption }}"
                        class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass"
                    >
                        <input
                            type="radio"
                            name="language"
                            value="{{ $languageOption }}"
                            wire:model.live="language"
                            class="accent-patina"
                        >
                        {{ __('settings.appearance.languages.'.$languageOption) }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        {{-- One switch for the background texture, named after the design's texture: linen paper
             (steampunk) or knitting (garnkorb, release 3). Atelier has none, so it is hidden there. --}}
        @php($currentStyle = \App\Enums\DesignStyle::fromCookie($style))
        @if ($currentStyle->hasTexture())
        <label class="mt-6 flex items-start gap-3">
            <input type="checkbox" wire:model.live="texture" class="mt-1 size-4 accent-patina">
            <span>
                <span class="font-semibold">{{ $currentStyle->textureLabel() }}</span>
                <span class="block text-sm text-ink/75">{{ $currentStyle->textureHint() }}</span>
            </span>
        </label>
        @endif
    </section>

    <x-ornament-divider class="mt-8" />

    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6">
        <h2 class="label-plate text-xl">{{ __('settings.collection.title') }}</h2>
        <ul class="mt-4 space-y-2">
            <li>
                <a href="{{ route('categories.index') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                    {{ __('categories.manage.title') }}
                </a>
                <p class="text-sm text-ink/75">{{ __('settings.collection.categories_hint') }}</p>
            </li>
            <li>
                <a href="{{ route('settings.merge') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                    {{ __('merge.title') }}
                </a>
                <p class="text-sm text-ink/75">{{ __('settings.collection.merge_hint') }}</p>
            </li>
        </ul>
    </section>

    {{-- Release 2, ticket 09: the optional login --}}
    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6">
        <h2 class="label-plate text-xl">{{ __('people.title') }}</h2>
        <p class="mt-4">
            <a href="{{ route('settings.people') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                {{ \App\Support\Login::enabled() ? __('people.title') : __('people.enable.title') }}
            </a>
        </p>
        <p class="text-sm text-ink/75">{{ \App\Support\Login::enabled() ? __('people.settings_hint_enabled') : __('people.settings_hint') }}</p>
    </section>

    {{-- Release 3, ticket 01: export and import the whole collection (managing person only) --}}
    @if (\App\Support\CurrentUser::isManager())
        <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-settings-data>
            <h2 class="label-plate text-xl">{{ __('data.title') }}</h2>
            <p class="mt-4">
                <a href="{{ route('settings.data') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                    {{ __('data.export.title') }} · {{ __('data.import.title') }} · {{ __('data.backup.title') }}
                </a>
            </p>
            <p class="text-sm text-ink/75">{{ __('data.settings_hint') }}</p>
        </section>
    @endif

    {{-- Release 4.1, ticket 02: the user guide, also behind the question mark in the header --}}
    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-settings-help>
        <h2 class="label-plate text-xl">{{ __('help.title') }}</h2>
        <p class="mt-4">
            <a href="{{ route('help') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                {{ __('help.open') }}
            </a>
        </p>
        <p class="text-sm text-ink/75">{{ __('help.settings_hint') }}</p>
    </section>
</div>
