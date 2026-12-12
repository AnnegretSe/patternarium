{{-- Ticket 13: the managing person switches the login off, after a question with a warning. --}}
<section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-disable-login x-data="{ asking: false }">
    <h2 class="label-plate text-xl">{{ __('login_switch.disable.title') }}</h2>
    <p class="mt-2">{{ __('login_switch.disable.intro') }}</p>

    <button
        type="button"
        x-show="! asking"
        x-on:click="asking = true; $nextTick(() => $refs.confirmDisable.focus())"
        class="mt-4 rounded-md border-2 border-oxblood px-4 py-1.5 font-semibold text-oxblood hover:bg-bg"
    >{{ __('login_switch.disable.button') }}</button>

    <div
        x-cloak
        x-show="asking"
        x-on:keydown.escape="asking = false"
        role="alertdialog"
        aria-labelledby="disable-login-question"
        aria-describedby="disable-login-warning"
        class="mt-4 rounded-md border-2 border-oxblood bg-bg p-4"
    >
        <p id="disable-login-question" class="font-semibold">{{ __('login_switch.disable.question') }}</p>
        <p id="disable-login-warning" class="mt-2">{{ __('login_switch.disable.warning') }}</p>
        <div class="mt-3 flex flex-wrap gap-3">
            <button
                type="button"
                x-ref="confirmDisable"
                wire:click="disable"
                class="rounded-md bg-oxblood px-4 py-1.5 font-semibold text-surface hover:opacity-90"
            >{{ __('login_switch.disable.confirm') }}</button>
            <button type="button" x-on:click="asking = false" class="text-patina underline-offset-4 hover:underline">
                {{ __('login_switch.disable.cancel') }}
            </button>
        </div>
    </div>
</section>
