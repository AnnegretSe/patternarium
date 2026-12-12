@props(['fields', 'craft'])

{{-- Release 2: the fact sheet (Steckbrief). Only the fields of the chosen library are shown;
     the others stay in $factSheet and are saved unchanged. --}}
<fieldset data-fact-sheet-form>
    <legend class="font-semibold">{{ __('fact_sheet.title') }}</legend>
    <span class="text-sm text-ink/75">{{ __('fact_sheet.hint') }}</span>
    <div class="mt-2 grid gap-4 sm:grid-cols-2">
        @foreach ($fields as $field)
            <div wire:key="fact-sheet-{{ $field->value }}" @class(['sm:col-span-2' => $field->isMultiline()])>
                <label for="fact-sheet-{{ $field->value }}" class="text-sm font-semibold">{{ $field->label($craft) }}</label>
                @if ($field->isMultiline())
                    <textarea
                        id="fact-sheet-{{ $field->value }}"
                        wire:model="factSheet.{{ $field->value }}"
                        rows="2"
                        maxlength="{{ \App\Enums\FactSheetField::MAX_LENGTH }}"
                        class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass"
                        @error('factSheet.'.$field->value) aria-invalid="true" aria-describedby="fact-sheet-{{ $field->value }}-error" @enderror
                    ></textarea>
                @else
                    <input
                        id="fact-sheet-{{ $field->value }}"
                        type="text"
                        wire:model="factSheet.{{ $field->value }}"
                        maxlength="{{ \App\Enums\FactSheetField::MAX_LENGTH }}"
                        autocomplete="off"
                        @class([
                            'mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass',
                            'font-mono' => $field->isMeasurement(),
                        ])
                        @error('factSheet.'.$field->value) aria-invalid="true" aria-describedby="fact-sheet-{{ $field->value }}-error" @enderror
                    >
                @endif
                @error('factSheet.'.$field->value)
                    <p id="fact-sheet-{{ $field->value }}-error" class="mt-1 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </div>
</fieldset>
