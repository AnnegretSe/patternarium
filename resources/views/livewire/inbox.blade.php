<div class="mx-auto max-w-4xl">
    <h1 class="text-3xl">{{ __('inbox.title') }}</h1>
    <p class="mt-2 text-ink/75">{{ __('inbox.intro') }}</p>

    <x-drop-zone
        model="newFiles"
        :label="__('inbox.drop')"
        :button="__('files.browse')"
        class="mt-6 bg-surface py-8"
    />
    @error('newFiles.*')
        <p class="mt-2 text-oxblood">{{ $message }}</p>
    @enderror

    @foreach ($warnings as $warning)
        <div wire:key="warning-{{ $warning['id'] }}" role="alert" class="mt-4 rounded-md border-l-4 border-amber bg-surface px-4 py-3">
            <p class="font-semibold">{{ __('inbox.duplicate.title', ['name' => $warning['name']]) }}</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($warning['patterns'] as $pattern)
                    <li>
                        {{ __('inbox.duplicate.in_pattern') }}
                        <a href="{{ route('patterns.show', $pattern['id']) }}" class="text-patina underline underline-offset-4" wire:navigate>{{ $pattern['title'] }}</a>
                    </li>
                @endforeach
                @foreach ($warning['inbox'] as $name)
                    <li>{{ __('inbox.duplicate.in_inbox', ['name' => $name]) }}</li>
                @endforeach
            </ul>
            <div class="mt-2 flex gap-3">
                <button type="button" wire:click="keep({{ $warning['id'] }})" class="rounded-md border-2 border-brass px-3 py-1 hover:bg-bg">
                    {{ __('inbox.duplicate.keep') }}
                </button>
                <button type="button" wire:click="delete({{ $warning['id'] }})" class="rounded-md border-2 border-oxblood px-3 py-1 text-oxblood hover:bg-bg">
                    {{ __('inbox.duplicate.remove') }}
                </button>
            </div>
        </div>
    @endforeach

    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-4" aria-labelledby="inbox-files-heading">
        <h2 id="inbox-files-heading" class="sr-only">{{ __('inbox.files') }}</h2>
        @if ($files->isEmpty())
            <x-empty-state icon="spool" class="py-6">{{ __('inbox.empty') }}</x-empty-state>
        @else
            <div
                class="seam mb-2 flex flex-wrap items-center gap-3 border-b-2 pb-3"
                x-data="{ adding: false }"
            >
                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        class="size-4 accent-patina"
                        x-bind:checked="$wire.selected.length === {{ $files->count() }}"
                        x-on:change="$wire.set('selected', $event.target.checked ? @js($files->pluck('id')->map(fn ($id) => (string) $id)) : [])"
                    >
                    {{ __('inbox.select_all') }}
                </label>
                <span class="text-sm text-ink/75" x-text="@js(__('inbox.selected')).replace(':count', $wire.selected.length)"></span>
                <span class="ms-auto flex flex-wrap gap-2">
                    <button type="button" wire:click="createPattern" class="rounded-md bg-brass px-3 py-1 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                        {{ __('inbox.new_pattern') }}
                    </button>
                    <button type="button" x-on:click="adding = ! adding; $nextTick(() => $refs.patternSearch?.focus())" x-bind:aria-expanded="adding.toString()" class="rounded-md border-2 border-brass px-3 py-0.5 hover:bg-bg">
                        {{ __('inbox.add_to_pattern') }}
                    </button>
                </span>
                @error('selected')
                    <p class="w-full text-oxblood">{{ $message }}</p>
                @enderror
                <div x-cloak x-show="adding" class="w-full">
                    <label for="pattern-search" class="text-sm font-semibold">{{ __('inbox.find_pattern') }}</label>
                    <input
                        id="pattern-search"
                        type="search"
                        x-ref="patternSearch"
                        wire:model.live.debounce.250ms="patternSearch"
                        autocomplete="off"
                        class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-1.5 focus:border-brass"
                    >
                    @if ($patternMatches->isNotEmpty())
                        <ul class="mt-2 space-y-1">
                            @foreach ($patternMatches as $match)
                                <li wire:key="match-{{ $match->id }}">
                                    <button type="button" wire:click="addToPattern({{ $match->id }})" class="flex w-full items-center gap-2 rounded px-2 py-1 text-start hover:bg-bg">
                                        <x-craft-icon :craft="$match->craft" class="size-4" />
                                        {{ $match->title }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @elseif (trim($patternSearch) !== '')
                        <p class="mt-2 text-sm text-ink/75">{{ __('inbox.no_pattern_found') }}</p>
                    @endif
                </div>
            </div>
            <ul>
                @foreach ($files as $file)
                    <li wire:key="inbox-file-{{ $file->id }}" class="seam flex flex-wrap items-center gap-x-4 gap-y-1 border-b py-2 last:border-b-0">
                        <label class="flex min-w-0 grow items-center gap-3">
                            <input type="checkbox" value="{{ $file->id }}" wire:model.live="selected" class="size-4 shrink-0 accent-patina">
                            <span class="break-all">{{ $file->original_name }}</span>
                        </label>
                        <span class="font-mono text-sm text-ink/75">{{ \Illuminate\Support\Number::fileSize($file->size_bytes, precision: 1) }}</span>
                        <time datetime="{{ $file->created_at->toIso8601String() }}" class="font-mono text-sm text-ink/75">
                            {{ $file->created_at->locale(app()->getLocale())->isoFormat('L') }}
                        </time>
                        <span class="flex items-center gap-1">
                            @if ($file->isPdf())
                                <a href="{{ route('inbox-files.preview', $file) }}" class="rounded px-2 py-1 text-patina hover:bg-bg" wire:navigate>
                                    {{ __('files.preview') }}<span class="sr-only">: {{ $file->original_name }}</span>
                                </a>
                            @endif
                            <a href="{{ route('inbox-files.download', $file) }}" class="rounded px-2 py-1 text-patina hover:bg-bg">
                                {{ __('files.download') }}<span class="sr-only">: {{ $file->original_name }}</span>
                            </a>
                            <button
                                type="button"
                                wire:click="delete({{ $file->id }})"
                                wire:confirm="{{ __('inbox.delete_confirm', ['name' => $file->original_name]) }}"
                                class="rounded px-2 py-1 text-oxblood hover:bg-bg"
                            >
                                {{ __('inbox.delete') }}<span class="sr-only">: {{ $file->original_name }}</span>
                            </button>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
