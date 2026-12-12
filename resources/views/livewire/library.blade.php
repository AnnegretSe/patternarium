<div @if ($hasPendingThumbnails) wire:poll.3s @endif>
    <h1 class="sr-only">{{ __('library.title') }}</h1>

    @if (session('status'))
        <p role="status" class="mb-6 rounded-md border-l-4 border-patina bg-surface px-4 py-3">
            {{ session('status') }}
        </p>
    @endif

    <div class="grid gap-8 lg:grid-cols-[15rem_1fr]">
        <nav aria-labelledby="sidebar-categories" class="seam border-0 lg:border-e-2 lg:pe-4">
            <h2 id="sidebar-categories" class="font-sans text-sm font-semibold uppercase tracking-wide text-ink/75">
                {{ __('categories.title') }}
            </h2>
            @php($openIds = array_map(fn ($category) => $category->id, $activePath))
            @foreach ($sidebarCrafts as $sidebarCraft)
                @if (count($sidebarCrafts) > 1)
                    <h3 class="mt-4 flex items-center gap-2 font-sans font-semibold">
                        <x-craft-icon :craft="$sidebarCraft" class="size-4" />
                        {{ $sidebarCraft->label() }}
                    </h3>
                @endif
                <ul class="mt-2 space-y-0.5" wire:key="tree-{{ $sidebarCraft->value }}">
                    @forelse ($tree->roots($sidebarCraft) as $root)
                        <x-category-node :category="$root" :tree="$tree" :active-id="$activeCategory?->id" :open-ids="$openIds" :url-for="fn (int $id) => $this->urlWith(['category' => $id])" />
                    @empty
                        <li class="text-sm text-ink/75">{{ __('categories.none') }}</li>
                    @endforelse
                </ul>
            @endforeach

            <a
                href="{{ route('inbox') }}"
                class="seam mt-6 flex items-center justify-between gap-2 rounded border-t-2 px-1 pt-3 font-semibold hover:text-patina"
                wire:navigate
            >
                {{ __('inbox.title') }}
                <span data-inbox-count="{{ $inboxCount }}" class="rounded-full bg-surface px-2 font-mono text-sm ring-1 ring-ink/20">{{ $inboxCount }}</span>
            </a>
            <a
                href="{{ route('hints') }}"
                class="mt-1 flex items-center justify-between gap-2 rounded px-1 py-1 font-semibold hover:text-patina"
                wire:navigate
            >
                <span class="flex items-center gap-2"><x-icons.pin class="size-4 text-amber" />{{ __('hints.title') }}</span>
                <span data-hints-count="{{ $hintsCount }}" class="rounded-full bg-surface px-2 font-mono text-sm ring-1 ring-ink/20">{{ $hintsCount }}</span>
            </a>
        </nav>

        <div>
            {{-- Ticket 27: the controls row keeps its place in both views. The search bar opens from
                 the magnifier in the header (which also opens the filters); the funnel shows the
                 filters on their own. Behaviour: resources/js/library-search.js. --}}
            @php($hasControls = $patterns->isNotEmpty() || $filtered)
            <div
                data-library-search
                x-data="librarySearch({ focus: @js($focusSearch) })"
                x-on:open-search.window="openSearch()"
                x-on:toggle-search.window="toggleSearch()"
                x-effect="$dispatch('search-state', { open: $wire.searchOpen })"
            >
                @if ($hasControls)
                    <div class="mb-4 flex flex-wrap items-center gap-4" data-display-controls>
                        <button
                            type="button"
                            data-filter-toggle
                            aria-controls="filter-panel"
                            x-bind:aria-expanded="$wire.filtersOpen.toString()"
                            aria-expanded="{{ $filtersOpen ? 'true' : 'false' }}"
                            x-on:click="toggleFilters()"
                            class="flex items-center gap-1.5 rounded-md border-2 border-ink/55 px-3 py-1 text-sm aria-expanded:border-brass aria-expanded:bg-brass aria-expanded:text-on-brass"
                        >
                            <x-icons.funnel class="size-4" />
                            {{ __('library.filters.toggle') }}
                        </button>

                        <div class="ms-auto flex flex-wrap items-center gap-4">
                            <fieldset class="flex items-center gap-2">
                                <legend class="sr-only">{{ __('library.display.view') }}</legend>
                                @foreach ($views as $viewOption)
                                    <label class="cursor-pointer rounded-md border-2 border-ink/55 px-3 py-1 text-sm has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass has-focus-visible:outline-2 has-focus-visible:outline-patina">
                                        <input type="radio" name="library-view" value="{{ $viewOption->value }}" wire:model.live="view" class="sr-only">
                                        {{ $viewOption->label() }}
                                    </label>
                                @endforeach
                            </fieldset>
                            {{-- Stays in the list view (disabled) so nothing moves when switching. --}}
                            @php($isList = $libraryView === \App\Enums\LibraryView::List)
                            <div class="flex items-center gap-2">
                                <label for="tile-size" @class(['text-sm font-semibold', 'text-ink/75' => $isList])>
                                    {{ __('library.display.size') }}
                                    @if ($isList)
                                        <span class="font-normal">({{ __('library.display.size_grid_only') }})</span>
                                    @endif
                                </label>
                                <select id="tile-size" @disabled($isList) wire:model.live="tileSize" class="rounded-md border-2 border-ink/55 bg-bg px-2 py-1 text-sm disabled:opacity-60">
                                    @foreach ($tileSizes as $sizeOption)
                                        <option value="{{ $sizeOption->value }}">{{ $sizeOption->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- The filters sit below the search field. --}}
                <div
                    class="mb-4 flex flex-col gap-3"
                    x-show="$wire.searchOpen || $wire.filtersOpen"
                    @style(['display: none' => ! $searchOpen && ! $filtersOpen])
                >
                    <div
                        x-show="$wire.searchOpen"
                        data-search-bar="{{ $searchOpen ? 'open' : 'closed' }}"
                        @style(['display: none' => ! $searchOpen])
                    >
                        <label for="search" class="text-sm font-semibold">{{ __('library.filters.search') }}</label>
                        <input
                            id="search"
                            type="search"
                            x-ref="search"
                            wire:model.live.debounce.300ms="q"
                            x-on:keydown.escape="if ($event.target.value === '') closeSearch()"
                            placeholder="{{ __('library.filters.search_placeholder') }}"
                            autocomplete="off"
                            class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-1.5 focus:border-brass"
                        >
                    </div>

                    <div
                        id="filter-panel"
                        class="flex flex-wrap items-end gap-3"
                        x-show="$wire.filtersOpen"
                        data-filter-panel="{{ $filtersOpen ? 'open' : 'closed' }}"
                        @style(['display: none' => ! $filtersOpen])
                    >
                        @if ($manufacturers->isNotEmpty())
                            <div>
                                <label for="filter-manufacturer" class="text-sm font-semibold">{{ __('manufacturers.field') }}</label>
                                <select id="filter-manufacturer" wire:model.live="manufacturer" class="mt-1 block rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5">
                                    <option value="">{{ __('library.filters.any') }}</option>
                                    @foreach ($manufacturers as $manufacturerOption)
                                        <option value="{{ $manufacturerOption->id }}">{{ $manufacturerOption->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <label class="flex items-center gap-2 py-2">
                            <input
                                type="checkbox"
                                @checked($hints === '1')
                                x-on:change="$wire.set('hints', $event.target.checked ? '1' : '')"
                                class="size-4 accent-patina"
                            >
                            {{ __('library.filters.hints') }}
                        </label>

                        {{-- Release 2, ticket 07: status (of the current person) and difficulty,
                             several values at once, in every library and under "All". --}}
                        @foreach ($metadataFilters as $metadataFilter)
                            <fieldset data-filter-group="{{ $metadataFilter->value }}" wire:key="filter-group-{{ $metadataFilter->value }}">
                                <legend class="text-sm font-semibold">{{ __($metadataFilter->value.'.field') }}</legend>
                                <div class="mt-1 flex flex-wrap gap-x-3">
                                    @foreach ($metadataFilter->options() as $option)
                                        <label class="flex items-center gap-1.5 py-1" wire:key="filter-{{ $metadataFilter->value }}-{{ $option }}">
                                            <input
                                                type="checkbox"
                                                data-filter-{{ $metadataFilter->value }}="{{ $option }}"
                                                @checked(in_array($option, $activeMetadata[$metadataFilter->value], true))
                                                wire:click="toggleFilterValue('{{ $metadataFilter->value }}', '{{ $option }}')"
                                                class="size-4 accent-patina"
                                            >
                                            {{ $metadataFilter->label($option) }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach

                        @if ($showFileFilters)
                            <div>
                                <label for="filter-format" class="text-sm font-semibold">{{ __('library.filters.format') }}</label>
                                <select id="filter-format" wire:model.live="format" class="mt-1 block rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5 font-mono">
                                    <option value="">{{ __('library.filters.any') }}</option>
                                    @foreach ($paperFormats as $paperFormat)
                                        <option value="{{ $paperFormat->value }}">{{ $paperFormat->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="flex items-center gap-2 py-2">
                                <input
                                    type="checkbox"
                                    @checked($layers === '1')
                                    x-on:change="$wire.set('layers', $event.target.checked ? '1' : '')"
                                    class="size-4 accent-patina"
                                >
                                {{ __('library.filters.layers') }}
                            </label>
                        @endif

                        @if ($showFileTypeFilter)
                            {{-- Release 3: "hat SVG" / "hat PNG" in plotting. --}}
                            <div>
                                <label for="filter-filetype" class="text-sm font-semibold">{{ __('library.filters.file_type') }}</label>
                                <select id="filter-filetype" wire:model.live="filetype" class="mt-1 block rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5 font-mono">
                                    <option value="">{{ __('library.filters.any') }}</option>
                                    @foreach ($fileTypes as $fileType)
                                        <option value="{{ $fileType }}">{{ strtoupper($fileType) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            @if ($chips !== [])
                <div class="mb-4 flex flex-wrap items-center gap-2" aria-label="{{ __('library.filters.active') }}" role="group">
                    @foreach ($chips as $chip)
                        <button
                            type="button"
                            data-filter-chip="{{ $chip['name'] }}"
                            wire:click="clearFilter('{{ $chip['name'] }}')"
                            class="flex items-center gap-1.5 rounded-full bg-surface px-3 py-0.5 text-sm ring-2 ring-patina hover:bg-bg"
                            title="{{ __('library.filters.remove', ['filter' => $chip['label']]) }}"
                        >
                            {{ $chip['label'] }}
                            <span aria-hidden="true" class="text-patina">✕</span>
                            <span class="sr-only">{{ __('library.filters.remove', ['filter' => $chip['label']]) }}</span>
                        </button>
                    @endforeach
                    @if (count($chips) > 1)
                        <button type="button" wire:click="clearFilters" class="px-2 text-sm text-patina underline-offset-4 hover:underline">
                            {{ __('library.filters.clear_all') }}
                        </button>
                    @endif
                </div>
            @endif

            @if ($activeCategory)
                <div class="mb-6 flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="text-2xl">
                        @foreach ($activePath as $step)
                            @unless ($loop->first) <span class="text-ink/50" aria-hidden="true">→</span><span class="sr-only">/</span> @endunless
                            {{ $step->name }}
                        @endforeach
                    </h2>
                    <a href="{{ $this->urlWith(['category' => null]) }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                        {{ __('categories.show_all') }}
                    </a>
                </div>
            @endif

            @if ($filterTags->isNotEmpty())
                <div class="mb-6 flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold text-ink/75">{{ __('tags.title') }}:</span>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($filterTags as $filterTag)
                            @php($isActive = $activeTag?->id === $filterTag->id)
                            <li wire:key="filter-tag-{{ $filterTag->id }}">
                                <a
                                    href="{{ $this->urlWith(['tag' => $isActive ? null : $filterTag->id]) }}"
                                    @if ($isActive) aria-current="true" @endif
                                    class="flex items-center gap-1 rounded-full px-3 py-0.5 text-sm ring-1 ring-ink/20 hover:ring-copper aria-[current=true]:bg-brass aria-[current=true]:text-on-brass aria-[current=true]:ring-brass"
                                    wire:navigate
                                >
                                    {{ $filterTag->name }}
                                    @if ($isActive)
                                        <span aria-hidden="true">✕</span>
                                        <span class="sr-only">{{ __('tags.remove_filter', ['name' => $filterTag->name]) }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($notice)
                <p role="status" data-bulk-notice class="mb-4 rounded-md border-s-4 border-patina bg-surface px-4 py-2">{{ $notice }}</p>
            @endif

            @if ($patterns->isEmpty() && $filtered)
                <x-empty-state icon="pincushion" class="mt-12">{{ __('library.filtered_empty') }}</x-empty-state>
            @elseif ($patterns->isEmpty())
                <x-empty-state icon="spool" class="mt-16" :title="__('library.empty.title')">
                    <p>{{ __('library.empty.text') }}</p>
                    <a
                        href="{{ route('patterns.create') }}"
                        class="mt-6 inline-block rounded-md bg-brass px-5 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper"
                        wire:navigate
                    >
                        {{ __('library.empty.action') }}
                    </a>
                </x-empty-state>
            @else
                <p class="sr-only" role="status">{{ trans_choice('library.filters.count', $patterns->count()) }}</p>

                <p class="mb-2 text-end text-sm text-ink/75" id="keyboard-help">{{ __('library.keyboard_help') }}</p>

                {{-- Arrow keys move between patterns, Enter opens, Space or Ctrl+click selects, Esc clears. --}}
                <div
                    x-data="patternGrid"
                    x-on:keydown="onKeydown($event)"
                    x-on:click.capture="onClick($event)"
                    x-on:keydown.escape.window="if (! $event.target.closest('input, select, textarea')) $wire.clearSelection()"
                    aria-describedby="keyboard-help"
                >
                    @if ($libraryView === \App\Enums\LibraryView::List)
                        <table class="w-full text-start" data-pattern-list>
                            <thead>
                                <tr class="seam border-b-2">
                                    <th class="w-8 py-2"><span class="sr-only">{{ __('library.bulk.select_column') }}</span></th>
                                    <th class="py-2 pe-3 text-start">{{ __('patterns.fields.title') }}</th>
                                    <th class="py-2 pe-3 text-start">{{ __('manufacturers.field') }}</th>
                                    @if ($showCraft)
                                        <th class="py-2 pe-3 text-start">{{ __('patterns.fields.craft') }}</th>
                                    @endif
                                    <th class="py-2 pe-3 text-start" data-status-column>{{ __('status.field') }}</th>
                                    <th class="py-2 pe-3 text-start" data-difficulty-column>{{ __('difficulty.field') }}</th>
                                    <th class="py-2 text-start"><span class="sr-only">{{ __('hints.title') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($patterns as $pattern)
                                    @php($isSelected = in_array($pattern->id, $selected, true))
                                    <tr
                                        wire:key="row-{{ $pattern->id }}"
                                        data-pattern-item
                                        @class(['seam border-b', 'bg-surface outline-2 -outline-offset-2 outline-dashed outline-copper' => $isSelected])
                                    >
                                        <td class="py-1.5">
                                            <input type="checkbox" value="{{ $pattern->id }}" wire:model.live="selected" data-select class="size-4 accent-patina" aria-label="{{ __('library.bulk.select', ['title' => $pattern->title]) }}">
                                        </td>
                                        <td class="py-1.5 pe-3">
                                            <a href="{{ route('patterns.show', $pattern) }}" data-nav-item class="font-semibold hover:text-patina hover:underline" wire:navigate>{{ $pattern->title }}</a>
                                        </td>
                                        <td class="py-1.5 pe-3 text-ink/75">{{ $pattern->manufacturer?->name }}</td>
                                        @if ($showCraft)
                                            <td class="py-1.5 pe-3"><span class="flex items-center gap-2"><x-craft-icon :craft="$pattern->craft" class="size-4" />{{ $pattern->craft->label() }}</span></td>
                                        @endif
                                        <td class="py-1.5 pe-3">
                                            @if ($pattern->status)
                                                <span class="flex items-center gap-2"><x-status-icon :status="$pattern->status" class="size-4 text-patina" />{{ $pattern->status->label() }}</span>
                                            @endif
                                        </td>
                                        <td class="py-1.5 pe-3">
                                            @if ($pattern->difficulty)
                                                <x-difficulty-spools :difficulty="$pattern->difficulty" :show-label="false" />
                                            @endif
                                        </td>
                                        <td class="py-1.5">
                                            @if ($pattern->has_open_hints)
                                                <span title="{{ __('hints.tile') }}"><x-icons.pin class="size-4 text-amber" /><span class="sr-only">{{ __('hints.tile') }}</span></span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="grid {{ $tileSizeCase->gridClass() }}" data-tile-size="{{ $tileSizeCase->value }}">
                            @foreach ($patterns as $pattern)
                                <x-pattern-tile
                                    :pattern="$pattern"
                                    :show-craft="$showCraft"
                                    :selected="in_array($pattern->id, $selected, true)"
                                    :selecting="$selected !== []"
                                    wire:key="pattern-{{ $pattern->id }}"
                                />
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($selected !== [])
                    <section
                        class="seam sticky bottom-0 z-20 mt-6 rounded-t-md border-2 border-b-0 bg-surface p-4 shadow-lg"
                        aria-labelledby="bulk-heading"
                        data-bulk-bar
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 id="bulk-heading" class="font-sans text-lg font-semibold">{{ trans_choice('library.bulk.selected', count($selected)) }}</h2>
                            <button type="button" wire:click="clearSelection" class="text-patina underline-offset-4 hover:underline">{{ __('library.bulk.clear') }}</button>
                        </div>
                        <div class="mt-3 grid gap-4 md:grid-cols-3">
                            <form wire:submit="assignCategory" class="flex flex-col gap-1">
                                <label for="bulk-category" class="text-sm font-semibold">{{ __('library.bulk.category') }}</label>
                                @if ($bulkCraft)
                                    <div class="flex gap-2">
                                        <select id="bulk-category" wire:model="bulkCategory" class="min-w-0 grow rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5">
                                            <option value="">{{ __('library.bulk.choose') }}</option>
                                            @foreach ($bulkCategories as $option)
                                                <option value="{{ $option['category']->id }}">{{ str_repeat('  ', $option['depth']) }}{{ $option['category']->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-md bg-brass px-3 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('library.bulk.apply') }}</button>
                                    </div>
                                @else
                                    <p id="bulk-category" class="text-sm text-ink/75">{{ __('library.bulk.mixed_libraries') }}</p>
                                @endif
                                @error('bulkCategory') <p class="text-oxblood">{{ $message }}</p> @enderror
                            </form>
                            <form wire:submit="addTag" class="flex flex-col gap-1">
                                <label for="bulk-tag" class="text-sm font-semibold">{{ __('library.bulk.tag') }}</label>
                                <div class="flex gap-2">
                                    <input id="bulk-tag" type="text" list="bulk-tags" wire:model="bulkTag" maxlength="100" autocomplete="off" class="min-w-0 grow rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5 focus:border-brass">
                                    <button type="submit" class="rounded-md bg-brass px-3 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('library.bulk.apply') }}</button>
                                </div>
                                <datalist id="bulk-tags">
                                    @foreach ($allTags as $tagName)
                                        <option value="{{ $tagName }}"></option>
                                    @endforeach
                                </datalist>
                                @error('bulkTag') <p class="text-oxblood">{{ $message }}</p> @enderror
                            </form>
                            <form wire:submit="setManufacturer" class="flex flex-col gap-1">
                                <label for="bulk-manufacturer" class="text-sm font-semibold">{{ __('library.bulk.manufacturer') }}</label>
                                <div class="flex gap-2">
                                    <input id="bulk-manufacturer" type="text" list="bulk-manufacturers" wire:model="bulkManufacturer" maxlength="255" autocomplete="off" aria-describedby="bulk-manufacturer-hint" class="min-w-0 grow rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5 focus:border-brass">
                                    <button type="submit" class="rounded-md bg-brass px-3 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('library.bulk.apply') }}</button>
                                </div>
                                <p id="bulk-manufacturer-hint" class="text-sm text-ink/75">{{ __('library.bulk.manufacturer_hint') }}</p>
                                <datalist id="bulk-manufacturers">
                                    @foreach ($allManufacturers as $manufacturerName)
                                        <option value="{{ $manufacturerName }}"></option>
                                    @endforeach
                                </datalist>
                                @error('bulkManufacturer') <p class="text-oxblood">{{ $message }}</p> @enderror
                            </form>
                            <x-library.bulk-status-difficulty />
                        </div>
                    </section>
                @endif
            @endif
        </div>
    </div>
</div>
