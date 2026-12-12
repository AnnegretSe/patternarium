@props(['statuses'])
{{-- Status of the pattern form (release 2, ticket 04); "no status" is a choice of its own. --}}
<fieldset data-status-field>
    <legend class="font-semibold">{{ __('status.field') }}</legend>
    <div class="mt-2 flex flex-wrap gap-3">
        <label class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass">
            <input type="radio" name="status" value="" wire:model="status" class="accent-patina">
            {{ __('status.none') }}
        </label>
        @foreach ($statuses as $option)
            <label class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass">
                <input
                    type="radio"
                    name="status"
                    value="{{ $option->value }}"
                    wire:model="status"
                    class="accent-patina"
                    @error('status') aria-invalid="true" aria-describedby="status-error" @enderror
                >
                <x-status-icon :status="$option" class="size-5" />
                {{ $option->label() }}
            </label>
        @endforeach
    </div>
    @error('status')
        <p id="status-error" class="mt-2 text-oxblood">{{ $message }}</p>
    @enderror
</fieldset>
