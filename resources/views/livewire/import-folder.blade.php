@php
    // Indentation per tree level (literal classes for Tailwind).
    $indent = ['ps-0', 'ps-5', 'ps-10', 'ps-15', 'ps-20', 'ps-25', 'ps-30'];
@endphp
<div class="mx-auto max-w-7xl">
    <h1 class="text-3xl">{{ __('import.title') }}</h1>
    <p class="mt-2 text-ink/75">{{ __('import.intro') }}</p>

    @if ($plan === null)
        <fieldset class="mt-6">
            <legend class="font-semibold">{{ __('import.library') }}</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($crafts as $craftOption)
                    <label class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass">
                        <input type="radio" name="craft" value="{{ $craftOption->value }}" wire:model="craft" class="accent-patina">
                        <x-craft-icon :craft="$craftOption" class="size-5" />
                        {{ $craftOption->label() }}
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-sm text-ink/75">{{ __('import.library_hint') }}</p>
            @error('craft')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </fieldset>

        <div
            class="seam mt-6 flex flex-col items-center gap-2 rounded-md border-2 bg-surface px-6 py-8 text-center"
            data-folder-upload
            x-data="folderUpload(@js([
                'url' => route('uploads.store'),
                'texts' => [
                    'fileOf' => __('uploads.file_of'),
                    'failed' => __('uploads.failed'),
                    'network' => __('uploads.network'),
                    'cancelled' => __('uploads.cancelled'),
                    'empty' => __('import.empty_folder'),
                ],
            ]))"
            x-bind:class="over && 'border-brass bg-bg'"
            x-on:dragover.prevent="over = true"
            x-on:dragleave.prevent="over = false"
            x-on:drop.prevent="over = false; fromDrop($event)"
        >
            <p>{{ __('import.drop') }}</p>
            <p class="text-sm">{{ __('files.or') }}</p>
            <label class="cursor-pointer rounded-md border-2 border-brass px-4 py-1.5 font-semibold hover:bg-bg focus-within:outline-2 focus-within:outline-patina">
                {{ __('import.browse') }}
                <input type="file" webkitdirectory multiple class="sr-only" x-on:change="fromInput($event)" x-bind:disabled="uploading">
            </label>
            <p class="text-sm text-ink/75">{{ __('import.loose_files') }}</p>

            <div x-cloak x-show="uploading" class="mt-2 w-full max-w-xl text-start">
                <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                    <span class="min-w-0 truncate"><span x-text="fileText"></span>: <span x-text="name"></span></span>
                    <span class="font-mono" x-text="sizeText"></span>
                </div>
                <div
                    class="tape-measure mt-1"
                    role="progressbar"
                    aria-label="{{ __('uploads.progress_label') }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    x-bind:aria-valuenow="percent"
                    x-bind:aria-valuetext="percent + ' % · ' + sizeText"
                >
                    <div class="tape-measure-fill" x-bind:style="{ width: percent + '%' }"></div>
                </div>
                <div class="mt-1 flex items-center justify-between gap-2">
                    <span class="font-mono text-sm" x-text="percent + ' %'"></span>
                    <button type="button" x-on:click="cancel()" class="rounded px-2 py-1 text-sm text-oxblood hover:bg-bg">
                        {{ __('uploads.cancel') }}
                    </button>
                </div>
            </div>
            <div x-cloak x-show="analysing" role="status" class="text-sm">{{ __('import.analysing') }}</div>
            <ul x-cloak x-show="messages.length" class="text-sm text-oxblood" role="status">
                <template x-for="message in messages"><li x-text="message"></li></template>
            </ul>
        </div>
    @else
        <section class="mt-6" aria-labelledby="preview-heading">
            <h2 id="preview-heading" class="label-plate text-xl">{{ __('import.preview.title') }}</h2>
            <p class="mt-1" data-import-totals>
                {{ trans_choice('import.totals.patterns', $totals['patterns']) }} ·
                {{ trans_choice('import.totals.categories', $totals['categories']) }} ·
                {{ trans_choice('import.totals.files', $totals['files']) }}
                @if ($totals['duplicates']) · {{ trans_choice('import.totals.duplicates', $totals['duplicates']) }} @endif
                @if ($totals['skipped']) · {{ trans_choice('import.totals.skipped', $totals['skipped']) }} @endif
                @if ($totals['inbox']) · {{ trans_choice('import.totals.inbox', $totals['inbox']) }} @endif
            </p>
            @if ($totals['uncertain'])
                <p class="mt-2 rounded-md border-s-4 border-amber bg-surface px-3 py-2">
                    {{ trans_choice('import.totals.uncertain', $totals['uncertain']) }}
                </p>
            @endif

            <form wire:submit="applyManufacturer" class="mt-4 flex flex-wrap items-end gap-3 rounded-md bg-surface p-3">
                <div>
                    <label for="bulk-manufacturer" class="font-semibold">{{ __('import.bulk.label') }}</label>
                    <input
                        id="bulk-manufacturer"
                        type="text"
                        list="import-manufacturers"
                        wire:model="bulkManufacturer"
                        maxlength="255"
                        autocomplete="off"
                        class="mt-1 block rounded-md border-2 border-ink/55 bg-bg px-3 py-1.5 focus:border-brass"
                        aria-describedby="bulk-hint"
                    >
                </div>
                <button type="submit" class="rounded-md border-2 border-brass px-4 py-1.5 font-semibold hover:bg-bg disabled:opacity-60" @disabled($selected === [])>
                    {{ __('import.bulk.apply') }}
                </button>
                <span class="py-1.5 text-sm" aria-live="polite">{{ trans_choice('import.bulk.selected', count($selected)) }}</span>
                <p id="bulk-hint" class="w-full text-sm text-ink/75">{{ __('import.bulk.hint') }}</p>
                @error('bulkManufacturer')
                    <p class="w-full text-oxblood">{{ $message }}</p>
                @enderror
            </form>
            <datalist id="import-manufacturers">
                @foreach ($manufacturers as $name)
                    <option value="{{ $name }}"></option>
                @endforeach
            </datalist>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="seam border-b-2 text-start">
                            <th class="py-2 pe-2 text-start"><span class="sr-only">{{ __('import.bulk.label') }}</span></th>
                            <th class="py-2 pe-3 text-start">{{ __('import.preview.entry') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('import.preview.type') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('import.preview.category') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('manufacturers.field') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('import.preview.properties') }}</th>
                            <th class="py-2 pe-3 text-start">{{ __('import.preview.action') }}</th>
                            <th class="py-2 text-start">{{ __('import.preview.note') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php
                                $editable = $row['id'] !== null;
                                $label = $row['kind'] === 'pattern' ? $row['title'] : $row['name'];
                            @endphp
                            <tr
                                wire:key="row-{{ $row['id'] ?? $row['kind'].'-'.$loop->index }}"
                                @class([
                                    'seam border-b align-top',
                                    'text-ink/75' => $row['action'] === 'skip',
                                    'bg-surface' => in_array($row['kind'], ['root', 'category'], true) && ! $row['uncertain'],
                                    'border-s-4 border-s-amber bg-surface' => $row['uncertain'],
                                ])
                                data-kind="{{ $row['kind'] }}"
                                data-action="{{ $row['action'] }}"
                            >
                                <td class="py-1.5 pe-2">
                                    @if ($editable && in_array($row['kind'], ['root', 'category', 'pattern'], true))
                                        <input
                                            type="checkbox"
                                            value="{{ $row['id'] }}"
                                            wire:model.live="selected"
                                            class="mt-1 size-4 accent-patina"
                                            aria-label="{{ __('import.preview.select', ['name' => $label]) }}"
                                        >
                                    @endif
                                </td>
                                <td class="py-1.5 pe-3 {{ $indent[min($row['depth'], count($indent) - 1)] }}">
                                    @if ($editable && $row['kind'] === 'pattern')
                                        <label for="title-{{ $row['id'] }}" class="sr-only">{{ __('import.preview.title_field') }}: {{ $row['name'] }}</label>
                                        <input
                                            id="title-{{ $row['id'] }}"
                                            type="text"
                                            wire:model.blur="edits.{{ $row['id'] }}.title"
                                            value="{{ $row['title'] }}"
                                            maxlength="255"
                                            class="w-full min-w-40 rounded-md border-2 border-ink/55 bg-bg px-2 py-1 font-semibold focus:border-brass"
                                            @error('edits.'.$row['id'].'.title') aria-invalid="true" @enderror
                                        >
                                        @error('edits.'.$row['id'].'.title')
                                            <p class="mt-1 text-oxblood">{{ $message }}</p>
                                        @enderror
                                        <span class="block break-all text-ink/75">{{ $row['name'] }}</span>
                                        @if (($edits[$row['id']]['title'] ?? $row['title']) !== $row['original'])
                                            <button
                                                type="button"
                                                wire:click="useOriginalTitle('{{ $row['id'] }}')"
                                                class="mt-0.5 text-patina underline underline-offset-4 hover:text-brass"
                                                aria-label="{{ __('import.preview.use_original_named', ['name' => $row['original']]) }}"
                                            >{{ __('import.preview.use_original') }}</button>
                                        @endif
                                    @else
                                        <span @class(['break-all', 'font-semibold' => in_array($row['kind'], ['root', 'category', 'pattern'], true), 'line-through' => $row['action'] === 'skip'])>
                                            {{ $label }}
                                        </span>
                                        @if ($row['kind'] === 'pattern' && $row['title'] !== $row['name'])
                                            <span class="block break-all text-ink/75">{{ $row['name'] }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-1.5 pe-3">
                                    <span class="whitespace-nowrap">{{ __('import.kinds.'.$row['kind']) }}</span>
                                    @if ($row['kind'] === 'category')
                                        <span class="text-ink/75">({{ $row['existing'] ? __('import.preview.existing') : __('import.preview.new') }})</span>
                                    @endif
                                    @if ($row['craft_switch'] && $editable)
                                        <label for="craft-{{ $row['id'] }}" class="sr-only">{{ __('import.preview.craft_field') }}: {{ $label }}</label>
                                        <select
                                            id="craft-{{ $row['id'] }}"
                                            wire:model.live="edits.{{ $row['id'] }}.craft"
                                            class="mt-1 block rounded-md border-2 border-ink/55 bg-bg px-2 py-1"
                                        >
                                            @foreach (\App\Import\ImportPlanner::YARN_CRAFTS as $yarnCraft)
                                                <option value="{{ $yarnCraft->value }}">{{ $yarnCraft->label() }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @if ($row['toggle'] && $editable)
                                        @php($toPattern = $row['kind'] !== 'pattern')
                                        <button
                                            type="button"
                                            wire:click="toggle('{{ $row['id'] }}')"
                                            class="mt-1 block whitespace-nowrap rounded border-2 border-patina px-2 py-0.5 text-patina hover:bg-bg"
                                            title="{{ $toPattern ? __('import.preview.make_pattern_hint') : __('import.preview.make_category_hint') }}"
                                        >⇄ {{ $toPattern ? __('import.preview.make_pattern') : __('import.preview.make_category') }}</button>
                                    @endif
                                </td>
                                <td class="py-1.5 pe-3">{{ $row['category'] }}</td>
                                <td class="py-1.5 pe-3">
                                    @if ($editable && $row['kind'] === 'pattern')
                                        <label for="manufacturer-{{ $row['id'] }}" class="sr-only">{{ __('manufacturers.field') }}: {{ $label }}</label>
                                        <input
                                            id="manufacturer-{{ $row['id'] }}"
                                            type="text"
                                            list="import-manufacturers"
                                            wire:model.blur="edits.{{ $row['id'] }}.manufacturer"
                                            value="{{ $row['manufacturer'] }}"
                                            maxlength="255"
                                            autocomplete="off"
                                            class="w-full min-w-32 rounded-md border-2 border-ink/55 bg-bg px-2 py-1 focus:border-brass"
                                        >
                                        @error('edits.'.$row['id'].'.manufacturer')
                                            <p class="mt-1 text-oxblood">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </td>
                                <td class="py-1.5 pe-3">
                                    @if ($row['file'])
                                        @php($fileId = $row['file']['id'])
                                        @php($craftCase = \App\Enums\Craft::from($row['file']['craft']))
                                        <div class="flex flex-wrap items-center gap-2">
                                            <label for="content-{{ $fileId }}" class="sr-only">{{ __('files.fields.content_type') }}: {{ $row['name'] }}</label>
                                            <select id="content-{{ $fileId }}" wire:model.live="edits.{{ $fileId }}.content_type" class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1">
                                                @foreach (\App\Enums\ContentType::availableFor($craftCase) as $type)
                                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                                @endforeach
                                            </select>
                                            @if ($craftCase === \App\Enums\Craft::Sewing)
                                                <label for="format-{{ $fileId }}" class="sr-only">{{ __('files.fields.paper_format') }}: {{ $row['name'] }}</label>
                                                <select id="format-{{ $fileId }}" wire:model.live="edits.{{ $fileId }}.paper_format" class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1 font-mono">
                                                    @foreach ($paperFormats as $format)
                                                        <option value="{{ $format->value }}">{{ $format->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <label class="flex items-center gap-1 whitespace-nowrap">
                                                    <input type="checkbox" wire:model.live="edits.{{ $fileId }}.has_layers" class="size-4 accent-patina">
                                                    {{ __('files.fields.has_layers') }}<span class="sr-only">: {{ $row['name'] }}</span>
                                                </label>
                                            @endif
                                            {{-- Release 4: the language, empty = unknown. --}}
                                            <label for="language-{{ $fileId }}" class="sr-only">{{ __('files.fields.language') }}: {{ $row['name'] }}</label>
                                            <select id="language-{{ $fileId }}" wire:model.live="edits.{{ $fileId }}.language" data-language-select class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1">
                                                <option value="">{{ __('files.fields.language') }}: {{ __('files.language_unknown') }}</option>
                                                @foreach ($languages as $code)
                                                    <option value="{{ $code }}">{{ \App\Files\LanguageSuggester::label($code) }}</option>
                                                @endforeach
                                            </select>
                                            @if ($row['guessed'])
                                                <span class="rounded-sm bg-amber px-1.5 text-on-amber" title="{{ __('files.guessed_hint') }}">{{ __('import.preview.guessed') }}</span>
                                            @endif
                                        </div>
                                    @else
                                        {{ $row['properties'] }}
                                        @if ($row['guessed'])
                                            <span class="rounded-sm bg-amber px-1.5 text-on-amber">{{ __('import.preview.guessed') }}</span>
                                        @endif
                                    @endif
                                    @if ($row['switch'])
                                        {{-- Release 3: a PNG in plotting is a motif or an image; switchable. --}}
                                        @php($toImage = $row['switch']['to'] === 'image')
                                        <button
                                            type="button"
                                            wire:click="toggleKind('{{ $row['switch']['id'] }}')"
                                            data-switch-kind="{{ $row['switch']['to'] }}"
                                            class="mt-1 block whitespace-nowrap rounded border-2 border-patina px-2 py-0.5 text-patina hover:bg-bg"
                                            title="{{ $toImage ? __('files.as_image_named', ['name' => $row['name']]) : __('files.as_motif_named', ['name' => $row['name']]) }}"
                                        >⇄ {{ $toImage ? __('files.as_image') : __('files.as_motif') }}</button>
                                    @endif
                                    @if ($row['supplement'])
                                        {{-- Release 4: a shop supplement is skipped; it can be taken over (as instructions) or skipped again. --}}
                                        @php($take = $row['supplement']['to'] === 'take')
                                        <button
                                            type="button"
                                            wire:click="toggleSupplement('{{ $row['supplement']['id'] }}')"
                                            data-switch-supplement="{{ $row['supplement']['to'] }}"
                                            class="mt-1 block whitespace-nowrap rounded border-2 border-patina px-2 py-0.5 text-patina hover:bg-bg"
                                            title="{{ $take ? __('import.supplement.take_named', ['name' => $row['name']]) : __('import.supplement.skip_named', ['name' => $row['name']]) }}"
                                        >⇄ {{ $take ? __('import.supplement.take') : __('import.supplement.skip') }}</button>
                                    @endif
                                </td>
                                <td class="py-1.5 pe-3">
                                    @if ($editable && $row['parent_action'] === 'import')
                                        <label for="action-{{ $row['id'] }}" class="sr-only">{{ __('import.preview.action') }}: {{ $label }}</label>
                                        <select id="action-{{ $row['id'] }}" wire:model.live="edits.{{ $row['id'] }}.action" class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1">
                                            @foreach ($actions as $action)
                                                <option value="{{ $action }}">{{ __('import.actions.'.$action) }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($row['kind'] !== 'inbox')
                                        <span class="whitespace-nowrap">{{ __('import.actions.'.$row['action']) }}</span>
                                        @if ($editable)
                                            <span class="block text-ink/75">({{ __('import.preview.follows_parent') }})</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-1.5">
                                    @if ($row['uncertain'])
                                        <span class="inline-flex items-center gap-1"><x-icons.pin class="size-4 text-amber" />{{ $row['note'] }}</span>
                                    @elseif ($row['note'])
                                        {{ $row['note'] }}
                                    @endif
                                    @if ($row['duplicate_of'])
                                        @if ($row['duplicate_of']['id'])
                                            <a href="{{ route('patterns.show', $row['duplicate_of']['id']) }}" target="_blank" class="text-patina underline underline-offset-4">„{{ $row['duplicate_of']['title'] }}“</a>
                                        @else
                                            <span class="break-all">({{ $row['duplicate_of']['path'] }})</span>
                                        @endif
                                    @endif
                                    @if ($row['hints'])
                                        <ul class="space-y-0.5" data-hints>
                                            @foreach ($row['hints'] as $hint)
                                                <li class="flex items-start gap-1" data-hint="{{ $hint['rule'] }}">
                                                    <x-icons.pin class="mt-0.5 size-4 shrink-0 text-amber" />
                                                    <span>
                                                        {{ __("hints.rules.{$hint['rule']}.title") }}@if ($hint['related']):
                                                            <a href="{{ route('patterns.show', $hint['related']) }}" target="_blank" class="text-patina underline underline-offset-4">{{ $hint['related']->title }}</a>
                                                        @endif
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-4">
                <button type="button" wire:click="import" wire:loading.attr="disabled" class="rounded-md bg-brass px-6 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                    {{ __('import.take_over') }}
                </button>
                <button type="button" wire:click="cancel" class="text-patina underline-offset-4 hover:underline">
                    {{ __('import.cancel') }}
                </button>
                <span wire:loading wire:target="import" role="status">{{ __('import.importing') }}</span>
            </div>
        </section>
    @endif
</div>
