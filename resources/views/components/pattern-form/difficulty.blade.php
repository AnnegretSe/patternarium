{{-- Ticket 05: difficulty in "Anlegen" / "Bearbeiten"; "not set" is a choice of its own. --}}
<fieldset data-difficulty-field>
    <legend class="font-semibold">{{ __('difficulty.field') }}</legend>
    <span class="text-sm text-ink/75">{{ __('difficulty.optional') }}</span>
    <div class="mt-2 flex flex-wrap gap-3">
        <label class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass">
            <input type="radio" name="difficulty" value="" wire:model="difficulty" class="accent-patina">
            {{ __('difficulty.none') }}
        </label>
        @foreach (\App\Enums\Difficulty::cases() as $level)
            <label class="group flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass">
                <input
                    type="radio"
                    name="difficulty"
                    value="{{ $level->value }}"
                    wire:model="difficulty"
                    class="accent-patina"
                    @error('difficulty') aria-invalid="true" aria-describedby="difficulty-error" @enderror
                >
                <x-difficulty-spools :difficulty="$level" />
            </label>
        @endforeach
    </div>
    @error('difficulty')
        <p id="difficulty-error" class="mt-2 text-oxblood">{{ $message }}</p>
    @enderror
</fieldset>
