<section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-manage-people>
    {{-- Ticket 10: only the managing person sees this section. --}}
    <h2 class="label-plate text-xl">{{ __('people.manage.title') }}</h2>

    @if ($notice !== '')
        <p role="status" class="mt-4 rounded-md border-l-4 border-patina bg-bg px-4 py-2">{{ $notice }}</p>
    @endif

    <ul class="mt-4 divide-y divide-ink/15">
        @foreach ($people as $person)
            @php($isManager = $person->is_manager)
            <li class="py-3" wire:key="manage-person-{{ $person->id }}" x-data="{ asking: null }" data-managed-person>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="flex size-8 items-center justify-center rounded-full bg-brass font-serif font-bold text-on-brass" aria-hidden="true">{{ $person->initial() }}</span>
                    <span class="font-semibold">{{ $person->name }}</span>
                    @if ($person->is($current))
                        <span class="text-sm text-ink/75">({{ __('people.list.you') }})</span>
                    @endif
                    @if ($isManager)
                        <x-badge>{{ __('people.list.manager') }}</x-badge>
                    @endif

                    @unless ($isManager)
                        <div class="ms-auto flex flex-wrap gap-x-3 gap-y-1 text-sm">
                            <button type="button" wire:click="startRename({{ $person->id }})" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.rename') }}</button>
                            <button type="button" wire:click="startReset({{ $person->id }})" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.reset') }}</button>
                            <button type="button" x-on:click="asking = 'handOver'" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.hand_over') }}</button>
                            <button type="button" x-on:click="asking = 'remove'" class="text-oxblood underline-offset-4 hover:underline">{{ __('people.manage.remove') }}</button>
                        </div>
                    @endunless
                </div>

                @if ($renaming === $person->id)
                    <form wire:submit="rename" class="mt-3 flex flex-wrap items-end gap-3">
                        <div class="grow">
                            <label for="rename-{{ $person->id }}" class="block text-sm font-semibold">{{ __('people.fields.name') }}</label>
                            <input id="rename-{{ $person->id }}" type="text" wire:model="renameName" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-1.5">
                            @error('renameName')
                                <p class="mt-1 text-oxblood">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('people.manage.save') }}</button>
                        <button type="button" wire:click="cancel" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.cancel') }}</button>
                    </form>
                @endif

                @if ($resetting === $person->id)
                    <form wire:submit="saveReset" class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="reset-{{ $person->id }}" class="block text-sm font-semibold">{{ __('people.reset.password') }}</label>
                            <input id="reset-{{ $person->id }}" type="password" wire:model="resetPassword" autocomplete="new-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-1.5">
                            @error('resetPassword')
                                <p class="mt-1 text-oxblood">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="reset-confirm-{{ $person->id }}" class="block text-sm font-semibold">{{ __('people.reset.confirm') }}</label>
                            <input id="reset-confirm-{{ $person->id }}" type="password" wire:model="resetPassword_confirmation" autocomplete="new-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-1.5">
                        </div>
                        <div class="flex gap-3 sm:col-span-2">
                            <button type="submit" class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('people.manage.save') }}</button>
                            <button type="button" wire:click="cancel" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.cancel') }}</button>
                        </div>
                    </form>
                @endif

                @unless ($isManager)
                    <div
                        x-cloak
                        x-show="asking === 'remove'"
                        x-on:keydown.escape="asking = null"
                        role="alertdialog"
                        aria-labelledby="remove-question-{{ $person->id }}"
                        class="mt-3 rounded-md border-2 border-oxblood bg-bg p-4"
                    >
                        <p id="remove-question-{{ $person->id }}">{{ __('people.manage.remove_confirm', ['name' => $person->name]) }}</p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            <button type="button" wire:click="remove({{ $person->id }})" class="rounded-md bg-oxblood px-4 py-1.5 font-semibold text-surface hover:opacity-90">{{ __('people.manage.remove_action') }}</button>
                            <button type="button" x-on:click="asking = null" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.cancel') }}</button>
                        </div>
                    </div>
                    <div
                        x-cloak
                        x-show="asking === 'handOver'"
                        x-on:keydown.escape="asking = null"
                        role="alertdialog"
                        aria-labelledby="hand-over-question-{{ $person->id }}"
                        class="mt-3 rounded-md border-2 border-brass bg-bg p-4"
                    >
                        <p id="hand-over-question-{{ $person->id }}">{{ __('people.manage.hand_over_confirm', ['name' => $person->name]) }}</p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            <button type="button" wire:click="handOver({{ $person->id }})" class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('people.manage.hand_over_action') }}</button>
                            <button type="button" x-on:click="asking = null" class="text-patina underline-offset-4 hover:underline">{{ __('people.manage.cancel') }}</button>
                        </div>
                    </div>
                @endunless
            </li>
        @endforeach
    </ul>

    <form wire:submit="add" class="seam mt-6 space-y-4 border-t-2 pt-4" data-add-person>
        <h3 class="font-semibold">{{ __('people.manage.add_title') }}</h3>
        <div>
            <label for="new-person-name" class="block font-semibold">{{ __('people.fields.name') }}</label>
            <input id="new-person-name" type="text" wire:model="newName" autocomplete="off" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
            @error('newName')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="new-person-password" class="block font-semibold">{{ __('people.manage.start_password') }}</label>
                <input id="new-person-password" type="password" wire:model="newPassword" autocomplete="new-password" aria-describedby="new-person-password-hint" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
                @error('newPassword')
                    <p class="mt-2 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="new-person-password-confirmation" class="block font-semibold">{{ __('people.fields.password_confirmation') }}</label>
                <input id="new-person-password-confirmation" type="password" wire:model="newPassword_confirmation" autocomplete="new-password" class="seam mt-1 w-full rounded-md border-2 bg-bg px-3 py-2">
            </div>
        </div>
        <p id="new-person-password-hint" class="text-sm text-ink/75">{{ __('people.manage.start_password_hint', ['min' => \App\Support\Passwords::MIN_LENGTH]) }}</p>
        <button type="submit" class="rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('people.manage.add') }}</button>
    </form>
</section>
