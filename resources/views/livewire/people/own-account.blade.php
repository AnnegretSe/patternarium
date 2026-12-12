<section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-own-account>
    {{-- Ticket 10: every person changes their own name and password. --}}
    <h2 class="label-plate text-xl">{{ __('people.own.title') }}</h2>

    @if ($notice !== '')
        <p role="status" class="mt-4 rounded-md border-l-4 border-patina bg-bg px-4 py-2">{{ $notice }}</p>
    @endif

    <form wire:submit="saveName" class="mt-4 flex flex-wrap items-end gap-3">
        <div class="grow">
            <label for="own-name" class="block font-semibold">{{ __('people.fields.name') }}</label>
            <input id="own-name" type="text" wire:model="name" autocomplete="username" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
            @error('name')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('people.own.save_name') }}</button>
    </form>

    <form wire:submit="savePassword" class="seam mt-6 space-y-4 border-t-2 pt-4">
        <h3 class="font-semibold">{{ __('people.own.password_title') }}</h3>
        <div>
            <label for="own-current-password" class="block font-semibold">{{ __('people.own.current_password') }}</label>
            <input id="own-current-password" type="password" wire:model="currentPassword" autocomplete="current-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
            @error('currentPassword')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="own-password" class="block font-semibold">{{ __('people.reset.password') }}</label>
                <input id="own-password" type="password" wire:model="password" autocomplete="new-password" aria-describedby="own-password-hint" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
                @error('password')
                    <p class="mt-2 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="own-password-confirmation" class="block font-semibold">{{ __('people.reset.confirm') }}</label>
                <input id="own-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
            </div>
        </div>
        <p id="own-password-hint" class="text-sm text-ink/75">{{ __('people.enable.password_hint', ['min' => \App\Support\Passwords::MIN_LENGTH]) }}</p>
        <button type="submit" class="rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('people.own.save_password') }}</button>
    </form>
</section>
