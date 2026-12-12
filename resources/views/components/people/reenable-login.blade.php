@props(['manager'])

{{-- Ticket 13: the login was on before; the managing person confirms with their password. --}}
<section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-reenable-login>
    <h2 class="label-plate text-xl">{{ __('login_switch.reenable.title') }}</h2>
    <p class="mt-2">{{ __('login_switch.reenable.intro') }}</p>

    <form wire:submit="reenable" class="mt-4 space-y-4">
        <div>
            <label for="reenable-password" class="block font-semibold">{{ __('login_switch.reenable.password', ['name' => $manager->name]) }}</label>
            <input id="reenable-password" type="password" wire:model="reenablePassword" autocomplete="current-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
            @error('reenablePassword')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
            {{ __('login_switch.reenable.submit') }}
        </button>
    </form>
</section>
