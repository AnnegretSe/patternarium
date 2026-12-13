@props(['key', 'row', 'contentTypes', 'paperFormats', 'showPaperFormats', 'showFileFormat' => false, 'toImage' => null, 'languages' => []])
{{-- Editable property cells of one file row; $key is the Livewire path, e.g. "rows.0" or "existing.2".
     Release 3 (plotting): the file format badge, and $toImage, the index of a new PNG that can become an image.
     Release 4: the language, empty = unknown; a stored code missing from $languages stays selectable. --}}
@php($id = str_replace('.', '-', $key))
@php($extension = strtoupper(pathinfo($row['name'], PATHINFO_EXTENSION)))
<td class="py-2 pr-3 align-top">
    <span class="break-all">{{ $row['name'] }}</span>
    @if ($showFileFormat && $extension !== '')
        <x-badge data-file-format>{{ $extension }}</x-badge>
    @endif
    <span class="block font-mono text-sm">{{ \Illuminate\Support\Number::fileSize($row['size'], precision: 1) }}</span>
    @if ($row['guessed'])
        <span
            class="mt-1 inline-block rounded-sm bg-amber px-1.5 text-sm text-on-amber"
            title="{{ __('files.guessed_hint') }}"
        >{{ __('files.guessed') }}</span>
    @endif
    @if ($toImage !== null)
        <button
            type="button"
            wire:click="fileToImage({{ $toImage }})"
            data-switch-kind="image"
            class="mt-1 block whitespace-nowrap rounded border-2 border-patina px-2 py-0.5 text-sm text-patina hover:bg-bg"
            title="{{ __('files.as_image_named', ['name' => $row['name']]) }}"
        >⇄ {{ __('files.as_image') }}</button>
    @endif
</td>
<td class="py-2 pr-3 align-top">
    <label for="content-{{ $id }}" class="sr-only">{{ __('files.fields.content_type') }}: {{ $row['name'] }}</label>
    <select
        id="content-{{ $id }}"
        wire:model.live="{{ $key }}.content_type"
        class="w-full rounded-md border-2 border-ink/55 bg-bg px-2 py-1"
    >
        @foreach ($contentTypes as $type)
            <option value="{{ $type->value }}">{{ $type->label() }}</option>
        @endforeach
    </select>
    @error("{$key}.content_type")
        <p class="mt-1 text-oxblood">{{ $message }}</p>
    @enderror
</td>
@if ($showPaperFormats)
    <td class="py-2 pr-3 align-top">
        <label for="format-{{ $id }}" class="sr-only">{{ __('files.fields.paper_format') }}: {{ $row['name'] }}</label>
        <select
            id="format-{{ $id }}"
            wire:model.live="{{ $key }}.paper_format"
            class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1 font-mono"
        >
            @foreach ($paperFormats as $format)
                <option value="{{ $format->value }}">{{ $format->label() }}</option>
            @endforeach
        </select>
        @error("{$key}.paper_format")
            <p class="mt-1 text-oxblood">{{ $message }}</p>
        @enderror
    </td>
    <td class="py-2 pr-3 align-top">
        <label class="flex items-center gap-2 py-1">
            <input type="checkbox" wire:model.live="{{ $key }}.has_layers" class="size-4 accent-patina">
            <span class="sr-only">{{ __('files.fields.has_layers') }}: {{ $row['name'] }}</span>
        </label>
    </td>
@endif
<td class="py-2 pr-3 align-top">
    <label for="language-{{ $id }}" class="sr-only">{{ __('files.fields.language') }}: {{ $row['name'] }}</label>
    <select
        id="language-{{ $id }}"
        wire:model.live="{{ $key }}.language"
        data-language-select
        class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1"
    >
        <option value="">{{ __('files.language_unknown') }}</option>
        @foreach (array_values(array_unique(array_filter([...$languages, $row['language'] ?? '']))) as $code)
            <option value="{{ $code }}">{{ \App\Files\LanguageSuggester::label($code) }}</option>
        @endforeach
    </select>
    @error("{$key}.language")
        <p class="mt-1 text-oxblood">{{ $message }}</p>
    @enderror
</td>
