<div class="mx-auto max-w-xl">
    <p class="text-sm">
        <a href="{{ route('settings') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>{{ __('settings.title') }}</a>
    </p>
    <h1 class="mt-1 text-3xl">{{ __('people.title') }}</h1>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md border-l-4 border-patina bg-surface px-4 py-3">{{ session('status') }}</p>
    @endif

    @if (! $loginEnabled && $loginWasEnabled)
        {{-- Ticket 13: switch the login on again --}}
        <x-people.reenable-login :manager="$current" />
    @elseif (! $loginEnabled)
        {{-- Ticket 09: switch the login on --}}
        <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-enable-login>
            <h2 class="label-plate text-xl">{{ __('people.enable.title') }}</h2>
            <p class="mt-2">{{ __('people.enable.intro') }}</p>
            <p class="mt-2 text-sm text-ink/75">{{ __('people.enable.you_manage') }}</p>

            <form wire:submit="enable" class="mt-4 space-y-4">
                <div>
                    <label for="person-name" class="block font-semibold">{{ __('people.fields.name') }}</label>
                    <input id="person-name" type="text" wire:model="name" autocomplete="username" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
                    @error('name')
                        <p class="mt-2 text-oxblood">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="person-password" class="block font-semibold">{{ __('people.fields.password') }}</label>
                    <input id="person-password" type="password" wire:model="password" autocomplete="new-password" aria-describedby="person-password-hint" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
                    <p id="person-password-hint" class="mt-1 text-sm text-ink/75">{{ __('people.enable.password_hint', ['min' => \App\Support\Passwords::MIN_LENGTH]) }}</p>
                    @error('password')
                        <p class="mt-2 text-oxblood">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="person-password-confirmation" class="block font-semibold">{{ __('people.fields.password_confirmation') }}</label>
                    <input id="person-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
                </div>
                <button type="submit" class="rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                    {{ __('people.enable.submit') }}
                </button>
            </form>
        </section>
    @else
        {{-- Ticket 10: the managing person manages the people, everyone else sees the list. --}}
        @if ($current->is_manager)
            <livewire:people.manage-people />
        @else
        <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-people-list>
            <h2 class="label-plate text-xl">{{ __('people.list.title') }}</h2>
            <p class="mt-2">{{ __('people.list.enabled') }}</p>
            <ul class="mt-4 space-y-2">
                @foreach ($people as $person)
                    <li class="flex items-center gap-3" wire:key="person-{{ $person->id }}">
                        <span class="flex size-8 items-center justify-center rounded-full bg-brass font-serif font-bold text-on-brass" aria-hidden="true">{{ $person->initial() }}</span>
                        <span class="font-semibold">{{ $person->name }}</span>
                        @if ($person->is($current))
                            <span class="text-sm text-ink/75">({{ __('people.list.you') }})</span>
                        @endif
                        @if ($person->is_manager)
                            <x-badge>{{ __('people.list.manager') }}</x-badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
        @endif

        {{-- Ticket 10: own name and password --}}
        <livewire:people.own-account />

        @if ($current->is_manager)
            <x-people.disable-login />
        @endif
    @endif
</div>
