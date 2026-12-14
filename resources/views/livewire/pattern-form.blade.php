<div class="mx-auto max-w-4xl">
    <h1 class="text-3xl">{{ $heading }}</h1>

    <form
        wire:submit="save"
        @if ($categoriesRemovedOnSave > 0)
            wire:confirm="{{ trans_choice('categories.switch_confirm', $categoriesRemovedOnSave) }}"
        @endif
        class="rivets seam mt-6 space-y-6 rounded-md border-2 bg-surface p-6"
        novalidate
        x-data="{ uploading: false }"
        x-on:livewire-upload-start="uploading = true"
        x-on:livewire-upload-finish="uploading = false"
    >
        <fieldset>
            <legend class="font-semibold">{{ __('patterns.fields.craft') }}</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($crafts as $craftOption)
                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass"
                    >
                        <input
                            type="radio"
                            name="craft"
                            value="{{ $craftOption->value }}"
                            wire:model.live="craft"
                            class="accent-patina"
                            @error('craft') aria-invalid="true" aria-describedby="craft-error" @enderror
                        >
                        <x-craft-icon :craft="$craftOption" class="size-5" />
                        {{ $craftOption->label() }}
                    </label>
                @endforeach
            </div>
            @error('craft')
                <p id="craft-error" class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
            @if ($categoriesRemovedOnSave > 0)
                <p role="status" class="mt-2 rounded-md border-l-4 border-amber bg-bg px-3 py-2">
                    {{ trans_choice('categories.switch_warning', $categoriesRemovedOnSave) }}
                </p>
            @endif
        </fieldset>

        <div>
            <label for="title" class="font-semibold">{{ __('patterns.fields.title') }}</label>
            <input
                id="title"
                type="text"
                wire:model="title"
                maxlength="255"
                autocomplete="off"
                class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass"
                @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
            >
            @error('title')
                <p id="title-error" class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
            <x-title-suggestions :suggestions="$titleSuggestions" class="mt-2" />
        </div>

        <div>
            <label for="manufacturer" class="font-semibold">{{ __('manufacturers.field') }}</label>
            <span class="text-sm text-ink/75">{{ __('manufacturers.optional') }}</span>
            {{-- Native datalist: the browser shows the suggestions, keyboard and screen reader included. --}}
            <input
                id="manufacturer"
                type="text"
                list="manufacturer-suggestions"
                wire:model.live.debounce.250ms="manufacturer"
                maxlength="255"
                autocomplete="off"
                class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass"
                aria-describedby="manufacturer-hint"
                @error('manufacturer') aria-invalid="true" @enderror
            >
            <datalist id="manufacturer-suggestions">
                @foreach ($manufacturerSuggestions as $suggestion)
                    <option value="{{ $suggestion }}"></option>
                @endforeach
            </datalist>
            <p id="manufacturer-hint" class="mt-1 text-sm text-ink/75" aria-live="polite">
                @if ($manufacturerIsNew)
                    {{ __('manufacturers.will_be_created') }}
                @endif
            </p>
            @error('manufacturer')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>

        {{-- Release 2, ticket 04 --}}
        <x-pattern-form.status-field :statuses="$statuses" />

        <fieldset>
            <legend class="font-semibold">{{ __('categories.field') }}</legend>
            <span class="text-sm text-ink/75">{{ __('categories.field_hint') }}</span>
            @if ($categoryGroups === [])
                <p class="mt-2 text-ink/75">{{ __('categories.none') }}</p>
            @else
                <div class="mt-2 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($categoryGroups as $group)
                        <ul class="seam rounded-md border-2 p-3" wire:key="category-group-{{ $group[0]['category']->id }}">
                            @foreach ($group as $row)
                                <li @class([
                                    'ps-4' => $row['depth'] === 1,
                                    'ps-8' => $row['depth'] === 2,
                                    'ps-12' => $row['depth'] >= 3,
                                ])>
                                    <label class="flex items-start gap-2 py-0.5 @if ($row['depth'] === 0) font-semibold @endif">
                                        <input
                                            type="checkbox"
                                            value="{{ $row['category']->id }}"
                                            wire:model="categoryIds"
                                            class="mt-1 size-4 accent-patina"
                                        >
                                        {{ $row['category']->name }}
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @endforeach
                </div>
            @endif
            @error('categoryIds.*')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="tag-input" class="font-semibold">{{ __('tags.field') }}</label>
            <span class="text-sm text-ink/75">{{ __('tags.field_hint') }}</span>
            @if ($tags !== [])
                <ul class="mt-2 flex flex-wrap gap-2" aria-label="{{ __('tags.chosen') }}">
                    @foreach ($tags as $index => $tagName)
                        <li wire:key="tag-{{ $index }}-{{ $tagName }}" class="flex items-center gap-1 rounded-full bg-bg py-0.5 ps-3 pe-1 ring-1 ring-ink/20">
                            {{ $tagName }}
                            <button
                                type="button"
                                wire:click="removeTag({{ $index }})"
                                class="rounded-full px-1.5 text-oxblood hover:bg-surface"
                                title="{{ __('tags.remove', ['name' => $tagName]) }}"
                            >
                                <span aria-hidden="true">✕</span>
                                <span class="sr-only">{{ __('tags.remove', ['name' => $tagName]) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-2 flex gap-2">
                <input
                    id="tag-input"
                    type="text"
                    list="tag-suggestions"
                    wire:model.live.debounce.250ms="tagInput"
                    wire:keydown.enter.prevent="addTag"
                    maxlength="100"
                    autocomplete="off"
                    class="block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass"
                >
                <datalist id="tag-suggestions">
                    @foreach ($tagSuggestions as $suggestion)
                        <option value="{{ $suggestion }}"></option>
                    @endforeach
                </datalist>
                <button type="button" wire:click="addTag" class="shrink-0 rounded-md border-2 border-brass px-4 py-1.5 hover:bg-bg">
                    {{ __('tags.add') }}
                </button>
            </div>
            @error('tags.*')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>

        <x-pattern-form.difficulty />

        <x-pattern-form.fact-sheet :fields="$factSheetFields" :craft="$factSheetCraft" />

        <section aria-labelledby="files-heading">
            <h2 id="files-heading" class="label-plate heading-plain text-lg">{{ __('files.title') }}</h2>

            <x-drop-zone
                model="newFiles"
                :label="__('files.drop')"
                :button="__('files.browse')"
                class="mt-2 py-8"
            />
            @error('newFiles.*')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror

            @if ($rows !== [] || $existingFiles !== [])
                <table class="mt-4 w-full border-collapse text-left">
                    <thead>
                        <tr class="seam border-b-2 text-sm">
                            <th scope="col" class="py-2 pr-3 font-semibold">{{ __('files.fields.file') }}</th>
                            <th scope="col" class="py-2 pr-3 font-semibold">{{ __('files.fields.content_type') }}</th>
                            @if ($showPaperFormats)
                                <th scope="col" class="py-2 pr-3 font-semibold">{{ __('files.fields.paper_format') }}</th>
                                <th scope="col" class="py-2 pr-3 font-semibold">{{ __('files.fields.has_layers') }}</th>
                            @endif
                            <th scope="col" class="py-2 pr-3 font-semibold">{{ __('files.fields.language') }}</th>
                            <th scope="col" class="py-2"><span class="sr-only">{{ __('files.remove') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($existingFiles as $index => $row)
                            <tr wire:key="existing-{{ $row['id'] }}" class="seam border-b">
                                <x-pattern-form.file-cells
                                    :key="'existing.'.$index"
                                    :row="$row"
                                    :content-types="$existingContentTypes[$index]"
                                    :paper-formats="$paperFormats"
                                    :show-paper-formats="$showPaperFormats"
                                    :show-file-format="$showFileFormats"
                                    :languages="$languages"
                                />
                                <td class="relative py-2 text-right align-top" x-data="{ asking: false }" x-on:keydown.escape="asking = false">
                                    <button
                                        type="button"
                                        x-on:click="asking = ! asking"
                                        x-bind:aria-expanded="asking.toString()"
                                        class="rounded px-2 py-1 text-oxblood hover:bg-bg"
                                        title="{{ __('files.delete_named', ['name' => $row['name']]) }}"
                                    >
                                        <span aria-hidden="true">✕</span>
                                        <span class="sr-only">{{ __('files.delete_named', ['name' => $row['name']]) }}</span>
                                    </button>
                                    <div
                                        x-cloak
                                        x-show="asking"
                                        x-on:click.outside="asking = false"
                                        role="alertdialog"
                                        class="absolute end-0 z-10 mt-1 w-72 rounded-md border-2 border-oxblood bg-surface p-3 text-start shadow-lg"
                                    >
                                        <p class="text-sm">{{ __('files.delete_confirm', ['name' => $row['name']]) }}</p>
                                        <div class="mt-2 flex flex-col gap-2">
                                            <button type="button" wire:click="deleteFile({{ $row['id'] }}, true)" class="rounded-md border-2 border-brass px-3 py-1 hover:bg-bg">
                                                {{ __('files.delete_to_inbox') }}
                                            </button>
                                            <button type="button" wire:click="deleteFile({{ $row['id'] }})" class="rounded-md bg-oxblood px-3 py-1 font-semibold text-surface hover:opacity-90">
                                                {{ __('files.delete_for_good') }}
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @foreach ($rows as $index => $row)
                            <tr wire:key="file-{{ $uploads[$index]->getFilename() }}" class="seam border-b">
                                <x-pattern-form.file-cells
                                    :key="'rows.'.$index"
                                    :row="$row"
                                    :content-types="$contentTypes"
                                    :paper-formats="$paperFormats"
                                    :show-paper-formats="$showPaperFormats"
                                    :show-file-format="$showFileFormats"
                                    :languages="$languages"
                                    :to-image="($switchable['files'][$index] ?? false) ? $index : null"
                                />
                                <td class="py-2 text-right align-top">
                                    <button
                                        type="button"
                                        wire:click="removeFile({{ $index }})"
                                        class="rounded px-2 py-1 text-oxblood hover:bg-bg"
                                        title="{{ __('files.remove_named', ['name' => $row['name']]) }}"
                                    >
                                        <span aria-hidden="true">✕</span>
                                        <span class="sr-only">{{ __('files.remove_named', ['name' => $row['name']]) }}</span>
                                    </button>
                                </td>
                            </tr>
                            @if (! empty($row['duplicates']))
                                <tr wire:key="duplicate-{{ $uploads[$index]->getFilename() }}">
                                    <td colspan="100" class="pb-3">
                                        <div role="alert" class="rounded-md border-s-4 border-amber bg-bg px-3 py-2">
                                            <p class="flex flex-wrap items-center gap-x-1">
                                                <x-icons.pin class="size-4 text-amber" />
                                                {{ __('patterns.duplicate.exists') }}
                                                @foreach ($row['duplicates'] as $duplicate)
                                                    <a href="{{ route('patterns.show', $duplicate['id']) }}" target="_blank" class="text-patina underline underline-offset-4">„{{ $duplicate['title'] }}“</a>@if (! $loop->last),@endif
                                                @endforeach
                                            </p>
                                            <div class="mt-2 flex flex-wrap gap-3">
                                                <button type="button" wire:click="keepDuplicate({{ $index }})" class="rounded-md border-2 border-brass px-3 py-0.5 hover:bg-surface">
                                                    {{ __('patterns.duplicate.keep') }}
                                                </button>
                                                <button type="button" wire:click="removeFile({{ $index }})" class="rounded-md border-2 border-oxblood px-3 py-0.5 text-oxblood hover:bg-surface">
                                                    {{ __('patterns.duplicate.remove') }}
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if ($imageRows !== [])
                <fieldset class="mt-4">
                    <legend class="font-semibold">{{ __('images.title') }}</legend>
                    <ul class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(8rem,1fr))] gap-3">
                        @foreach ($imageRows as $index => $image)
                            <li wire:key="image-{{ $imageUploads[$index]->getFilename() }}" class="flex flex-col gap-1">
                                <img
                                    src="{{ $imageUploads[$index]->temporaryUrl() }}"
                                    alt="{{ $image['name'] }}"
                                    class="aspect-square w-full rounded-md bg-bg object-cover ring-1 ring-ink/10"
                                >
                                <span class="truncate text-sm" title="{{ $image['name'] }}">{{ $image['name'] }}</span>
                                @if ($switchable['images'][$index] ?? false)
                                    <button
                                        type="button"
                                        wire:click="imageToFile({{ $index }})"
                                        data-switch-kind="motif"
                                        class="self-start whitespace-nowrap rounded border-2 border-patina px-2 py-0.5 text-sm text-patina hover:bg-bg"
                                        title="{{ __('files.as_motif_named', ['name' => $image['name']]) }}"
                                    >⇄ {{ __('files.as_motif') }}</button>
                                @endif
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <label class="flex items-center gap-1.5">
                                        <input type="radio" name="cover" value="{{ $index }}" wire:model.live.number="coverIndex" class="accent-patina">
                                        {{ __('images.cover') }}
                                    </label>
                                    <button
                                        type="button"
                                        wire:click="removeImage({{ $index }})"
                                        class="rounded px-1 text-oxblood hover:bg-bg"
                                        title="{{ __('files.remove_named', ['name' => $image['name']]) }}"
                                    >
                                        <span aria-hidden="true">✕</span>
                                        <span class="sr-only">{{ __('files.remove_named', ['name' => $image['name']]) }}</span>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @error('imageUploads.*')
                        <p class="mt-2 text-oxblood">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endif
        </section>

        <div class="flex items-center justify-end gap-4">
            <a href="{{ $cancelUrl }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                {{ __('patterns.create.cancel') }}
            </a>
            <button
                type="submit"
                class="rounded-md bg-brass px-5 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper disabled:opacity-50"
                x-bind:disabled="uploading"
            >
                {{ __('patterns.create.save') }}
            </button>
        </div>
    </form>
</div>
