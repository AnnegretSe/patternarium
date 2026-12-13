@php
    // Tile priority (SPEC: Kachelbild): cover, in plotting a mockup image, then the generated thumbnail.
    $tileImage = $pattern->tileImage();
    $thumbnailPending = $pattern->thumbnail_status === \App\Enums\ThumbnailStatus::Pending;
@endphp
<div class="mx-auto max-w-5xl" @if ($thumbnailPending && ($tileImage === null || $motifGrid !== [])) wire:poll.3s @endif x-data="{ enlarged: null }" x-on:keydown.escape.window="enlarged = null">
    {{-- Ticket 28: cover on the left (about a third), next to it library and categories,
         title, manufacturer, edit, tags and the collapsed hints. Below: files, comments,
         images; delete sits at the very bottom. --}}
    @php
        $coverSrc = match (true) {
            $tileImage !== null => route('images.show', [$tileImage, 'large']),
            $pattern->thumbnail_status === \App\Enums\ThumbnailStatus::Ready => route('patterns.thumbnail', ['pattern' => $pattern, 'v' => $pattern->thumbnail_updated_at?->timestamp]),
            default => null,
        };
        $coverName = $tileImage?->original_name ?? $pattern->title;
    @endphp
    <div @class(['grid items-start gap-8', 'sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]' => $coverSrc])>
        @if ($coverSrc)
            <button
                type="button"
                class="frame-brass block overflow-hidden rounded-md bg-surface shadow-sm ring-1 ring-ink/10 hover:ring-copper"
                x-on:click="enlarged = @js(['src' => $coverSrc, 'name' => $coverName, 'original' => $tileImage ? route('images.show', [$tileImage, 'original']) : $coverSrc])"
                title="{{ __('images.open_named', ['name' => $coverName]) }}"
            >
                <img
                    data-pattern-cover
                    src="{{ $coverSrc }}"
                    alt="{{ $tileImage?->original_name ?? '' }}"
                    class="w-full"
                >
            </button>
        @endif

        <div>
            <p data-pattern-context class="flex flex-wrap items-center gap-x-2 gap-y-1 text-ink/75">
                <span class="flex items-center gap-1.5">
                    <x-craft-icon :craft="$pattern->craft" class="size-5" />
                    {{ $pattern->craft->label() }}
                </span>
                @if ($categoryPaths !== [])
                    <span class="sr-only">{{ __('categories.title') }}:</span>
                    @foreach ($categoryPaths as $path)
                        <span aria-hidden="true">·</span>
                        <a
                            href="{{ route('library', ['category' => last($path)->id]) }}"
                            class="rounded underline-offset-4 hover:text-patina hover:underline"
                            wire:navigate
                        >
                            @foreach ($path as $step)
                                @unless ($loop->first) <span aria-hidden="true">→</span><span class="sr-only">/</span> @endunless
                                {{ $step->name }}
                            @endforeach
                        </a>
                    @endforeach
                @endif
            </p>
            <h1 class="mt-1 text-4xl">{{ $pattern->title }}</h1>
            @if ($pattern->manufacturer)
                <p data-pattern-manufacturer class="mt-1 text-lg text-ink/75">
                    <span class="sr-only">{{ __('manufacturers.field') }}:</span>
                    {{ $pattern->manufacturer->name }}
                </p>
            @endif

            {{-- Release 2, ticket 04 --}}
            <x-status-switcher :status="$pattern->status" class="mt-3" />
            @if ($pattern->difficulty)
                <p data-pattern-difficulty class="mt-2">
                    <span class="sr-only">{{ __('difficulty.field') }}:</span>
                    <x-difficulty-spools :difficulty="$pattern->difficulty" />
                </p>
            @endif

            <a
                href="{{ route('patterns.edit', $pattern) }}"
                class="mt-4 inline-block rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper"
                wire:navigate
            >{{ __('patterns.edit.action') }}</a>

            <div class="mt-5" data-pattern-tags>
                <h2 class="sr-only">{{ __('tags.title') }}</h2>
                <ul class="flex flex-wrap items-center gap-2">
                    @foreach ($tags as $tag)
                        <li wire:key="pattern-tag-{{ $tag->id }}" class="flex items-center rounded-full ring-1 ring-ink/20 hover:ring-copper">
                            <a
                                href="{{ route('library', ['tag' => $tag->id]) }}"
                                class="py-1 ps-3.5 pe-1 hover:text-patina"
                                wire:navigate
                            >{{ $tag->name }}</a>
                            <button
                                type="button"
                                wire:click="removeTag({{ $tag->id }})"
                                class="me-1 rounded-full px-1.5 text-oxblood hover:bg-bg"
                                title="{{ __('tags.remove', ['name' => $tag->name]) }}"
                            >
                                <span aria-hidden="true">✕</span>
                                <span class="sr-only">{{ __('tags.remove', ['name' => $tag->name]) }}</span>
                            </button>
                        </li>
                    @endforeach
                    <li>
                        <form wire:submit="addTag" class="flex items-center gap-1">
                            <label for="detail-tag-input" class="sr-only">{{ __('tags.add_to_pattern') }}</label>
                            <input
                                id="detail-tag-input"
                                type="text"
                                list="detail-tag-suggestions"
                                wire:model.live.debounce.250ms="tagInput"
                                maxlength="100"
                                autocomplete="off"
                                placeholder="{{ __('tags.add_placeholder') }}"
                                class="w-44 rounded-full border-2 border-ink/55 bg-bg px-3.5 py-1 focus:border-brass"
                                @error('tagInput') aria-invalid="true" aria-describedby="detail-tag-error" @enderror
                            >
                            <datalist id="detail-tag-suggestions">
                                @foreach ($tagSuggestions as $suggestion)
                                    <option value="{{ $suggestion }}"></option>
                                @endforeach
                            </datalist>
                            <button type="submit" class="rounded-full border-2 border-brass px-2.5 py-0.5 hover:bg-bg" title="{{ __('tags.add_to_pattern') }}">
                                <span aria-hidden="true">+</span>
                                <span class="sr-only">{{ __('tags.add_to_pattern') }}</span>
                            </button>
                        </form>
                    </li>
                </ul>
                @error('tagInput')
                    <p id="detail-tag-error" class="mt-1 text-oxblood">{{ $message }}</p>
                @enderror
            </div>

            <x-fact-sheet :pattern="$pattern" />

            @if ($hints->isNotEmpty())
                {{-- Collapsed by default; open/closed lives in $wire so re-renders keep it. --}}
                <div class="mt-5 rounded-md border-s-4 border-amber bg-surface px-4 py-2" data-pattern-hints>
                    <h2 class="font-sans font-semibold">
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 py-1 text-start"
                            aria-controls="pattern-hints"
                            aria-expanded="{{ $hintsOpen ? 'true' : 'false' }}"
                            x-bind:aria-expanded="$wire.hintsOpen.toString()"
                            x-on:click="$wire.hintsOpen = ! $wire.hintsOpen"
                        >
                            <x-icons.pin class="size-4 text-amber" />
                            {{ __('hints.title') }}
                            <span data-hints-count="{{ $hints->count() }}" class="rounded-full bg-bg px-2 font-mono text-sm ring-1 ring-ink/20">{{ $hints->count() }}</span>
                            <svg viewBox="0 0 16 16" class="ms-auto size-4 transition-transform" x-bind:class="$wire.hintsOpen && 'rotate-90'" aria-hidden="true">
                                <path d="M6 3l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </h2>
                    <ul
                        id="pattern-hints"
                        class="mb-1 mt-1 space-y-1"
                        x-show="$wire.hintsOpen"
                        data-hints-list="{{ $hintsOpen ? 'open' : 'closed' }}"
                        @style(['display: none' => ! $hintsOpen])
                    >
                        @foreach ($hints as $hint)
                            <li wire:key="hint-{{ $hint->id }}" class="flex flex-wrap items-center gap-x-3">
                                <span class="grow"><x-hint-label :hint="$hint" /></span>
                                <button type="button" wire:click="dismissHint({{ $hint->id }})" class="rounded px-2 py-0.5 text-sm text-patina hover:bg-bg" title="{{ __('hints.dismiss_hint') }}">
                                    {{ __('hints.dismiss') }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <section aria-labelledby="files-heading" class="frame-double mt-8 rounded-md bg-surface p-6">
        <h2 id="files-heading" class="text-xl">{{ __('files.title') }}</h2>

        @if ($motifGrid !== [])
            {{-- Release 3, ticket 04: the motifs as a grid of rendered previews (never the SVG itself),
                 on a light checkerboard so that transparent motifs stay visible in dark mode. --}}
            <ul class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(8rem,1fr))] gap-4" data-motif-grid aria-label="{{ __('files.motifs') }}">
                @foreach ($motifGrid as $motif)
                    @php
                        $downloads = array_map(fn ($file) => [
                            'href' => route('pattern-files.download', $file),
                            'label' => __('files.download_as', ['format' => $file->formatLabel()]),
                        ], $motif['files']);
                    @endphp
                    <li wire:key="motif-tile-{{ $motif['files'][0]->id }}" class="flex flex-col gap-1" data-motif-tile="{{ $motif['name'] }}">
                        @if ($motif['grid'])
                            <button
                                type="button"
                                class="motif-checker block overflow-hidden rounded-md ring-1 ring-ink/10 hover:ring-copper"
                                x-on:click="enlarged = @js(['src' => $motif['large'], 'name' => $motif['name'], 'checker' => true, 'downloads' => $downloads])"
                                title="{{ __('files.motif_open', ['name' => $motif['name']]) }}"
                            >
                                <img
                                    src="{{ $motif['grid'] }}"
                                    alt="{{ $motif['name'] }}"
                                    loading="lazy"
                                    class="aspect-square w-full object-contain p-2"
                                >
                            </button>
                        @elseif ($thumbnailPending)
                            <div data-motif-pending class="flex aspect-square flex-col items-center justify-center gap-1 rounded-md bg-bg/60 ring-1 ring-ink/10">
                                <x-icons.gear class="size-8 animate-[spin_4s_linear_infinite] text-brass" />
                                <span class="text-center text-sm text-ink/75">{{ __('files.motif_pending') }}</span>
                            </div>
                        @else
                            <div data-motif-placeholder class="flex aspect-square items-center justify-center rounded-md bg-bg/60 p-2 ring-1 ring-ink/10">
                                <span class="text-center text-sm text-ink/75">{{ __('files.motif_no_preview') }}</span>
                            </div>
                        @endif
                        <span class="truncate text-sm" title="{{ $motif['name'] }}">{{ $motif['name'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @forelse ($groups as $group)
            <div class="mt-5 first-of-type:mt-3">
                @if ($group['motifs'] !== null)
                    {{-- Release 3: one row per motif, its formats as download badges (the grid sits above). --}}
                    <h3 class="font-sans text-sm font-semibold uppercase tracking-wider">
                        {{ __('files.motifs') }}
                        <span class="font-mono font-normal">({{ count($group['motifs']) }})</span>
                    </h3>
                    <ul class="mt-1" data-motifs>
                        @foreach ($group['motifs'] as $motif)
                            <li class="seam flex flex-wrap items-center gap-x-3 gap-y-1 border-b py-2 last:border-b-0" wire:key="motif-{{ $motif['files'][0]->id }}" data-motif="{{ $motif['name'] }}">
                                <span class="min-w-0 grow break-all">{{ $motif['name'] }}</span>
                                <span class="sr-only">{{ __('files.formats') }}:</span>
                                @foreach ($motif['files'] as $file)
                                    <a
                                        href="{{ route('pattern-files.download', $file) }}"
                                        class="inline-flex items-center gap-1.5 text-patina underline-offset-4 hover:underline"
                                        title="{{ __('files.download_format', ['name' => $file->original_name, 'format' => $file->formatLabel()]) }}"
                                    >
                                        <x-badge data-file-format>{{ $file->formatLabel() }}</x-badge>
                                        <span class="font-mono text-sm">{{ \Illuminate\Support\Number::fileSize($file->size_bytes, precision: 1) }}</span>
                                        <span class="sr-only">{{ __('files.download_format', ['name' => $file->original_name, 'format' => $file->formatLabel()]) }}</span>
                                    </a>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                @else
                <h3 class="font-sans text-sm font-semibold uppercase tracking-wider">
                    {{ $group['type']->label() }}
                    <span class="font-mono font-normal">({{ $group['files']->count() }})</span>
                </h3>
                <ul class="mt-1">
                    @foreach ($group['files'] as $file)
                        <li class="seam flex flex-wrap items-center gap-x-3 gap-y-1 border-b py-2 last:border-b-0" wire:key="file-{{ $file->id }}">
                            <span class="min-w-0 grow break-all">{{ $file->original_name }}</span>
                            @if ($pattern->craft->hasMotifs() && $file->formatLabel() !== '')
                                <x-badge data-file-format>{{ $file->formatLabel() }}</x-badge>
                            @endif
                            @if ($file->language)
                                <x-badge data-file-language title="{{ \App\Files\LanguageSuggester::label($file->language) }}">
                                    <span aria-hidden="true">{{ mb_strtoupper($file->language) }}</span>
                                    <span class="sr-only">{{ __('files.fields.language') }}: {{ \App\Files\LanguageSuggester::label($file->language) }}</span>
                                </x-badge>
                            @endif
                            @if ($pattern->craft->hasPaperFormats())
                                <x-badge>{{ $file->paper_format->label() }}</x-badge>
                                @if ($file->has_layers)
                                    <x-badge>{{ __('files.layers') }}</x-badge>
                                @endif
                            @endif
                            <span class="font-mono text-sm">{{ \Illuminate\Support\Number::fileSize($file->size_bytes, precision: 1) }}</span>
                            @if ($file->isPdf())
                                <a
                                    href="{{ route('pattern-files.preview', $file) }}"
                                    class="text-patina underline-offset-4 hover:underline"
                                    title="{{ __('files.preview_named', ['name' => $file->original_name]) }}"
                                    wire:navigate
                                >
                                    {{ __('files.preview') }}
                                </a>
                            @endif
                            <a
                                href="{{ route('pattern-files.download', $file) }}"
                                class="text-patina underline-offset-4 hover:underline"
                                title="{{ __('files.download_named', ['name' => $file->original_name]) }}"
                            >
                                {{ __('files.download') }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                @endif
            </div>
        @empty
            <p class="mt-2">{{ __('files.none') }}</p>
        @endforelse
    </section>

    <section aria-labelledby="comments-heading" class="frame-double mt-8 rounded-md bg-surface p-6">
        <h2 id="comments-heading" class="text-xl">{{ __('comments.title') }}</h2>

        <form wire:submit="addComment" class="mt-4" novalidate>
            <label for="comment-body" class="sr-only">{{ __('comments.field') }}</label>
            <textarea
                id="comment-body"
                wire:model="commentBody"
                rows="3"
                maxlength="5000"
                placeholder="{{ __('comments.placeholder') }}"
                class="block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass"
                @error('commentBody') aria-invalid="true" aria-describedby="comment-error" @enderror
            ></textarea>
            @error('commentBody')
                <p id="comment-error" class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
            <div class="mt-2 flex justify-end">
                <button type="submit" class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                    {{ __('comments.save') }}
                </button>
            </div>
        </form>

        @if ($comments->isEmpty())
            <p class="mt-4 text-ink/75">{{ __('comments.none') }}</p>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($comments as $comment)
                    <li wire:key="comment-{{ $comment->id }}" class="seam border-t-2 pt-3">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="text-sm text-ink/75">
                                {{-- Release 2, ticket 11: the author, only while the login is on. --}}
                                @if ($showCommentAuthors)
                                    <span data-comment-author class="font-semibold">{{ $comment->author?->name ?? __('comments.former_person') }}</span>
                                    <span aria-hidden="true">·</span>
                                @endif
                                <time datetime="{{ $comment->created_at->toIso8601String() }}" class="font-mono">
                                    {{ $comment->created_at->locale(app()->getLocale())->isoFormat('LL') }}
                                </time>
                            </p>
                            <button
                                type="button"
                                wire:click="deleteComment({{ $comment->id }})"
                                wire:confirm="{{ __('comments.delete_confirm') }}"
                                class="rounded px-2 py-1 text-sm text-oxblood hover:bg-bg"
                            >{{ __('comments.delete') }}</button>
                        </div>
                        {{-- Escaped as usual; whitespace-pre-line keeps the line breaks. --}}
                        <p class="mt-1 whitespace-pre-line break-words">{{ $comment->body }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="images-heading" class="frame-double mt-8 rounded-md bg-surface p-6">
        <h2 id="images-heading" class="text-xl">{{ __('images.title') }}</h2>

        @if ($images->isEmpty())
            <p class="mt-2">{{ __('images.none') }}</p>
        @else
            <ul class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-4">
                @foreach ($images as $image)
                    @php($isCover = $pattern->cover_image_id === $image->id)
                    <li wire:key="image-{{ $image->id }}" class="flex flex-col gap-1">
                        <button
                            type="button"
                            class="relative block overflow-hidden rounded-md ring-1 ring-ink/10 hover:ring-copper"
                            x-on:click="enlarged = @js(['src' => route('images.show', [$image, 'large']), 'name' => $image->original_name, 'original' => route('images.show', [$image, 'original'])])"
                            title="{{ __('images.open_named', ['name' => $image->original_name]) }}"
                        >
                            <img
                                src="{{ route('images.show', [$image, 'tile']) }}"
                                alt="{{ $image->original_name }}"
                                loading="lazy"
                                class="aspect-square w-full bg-bg object-cover"
                            >
                            @if ($isCover)
                                <x-badge class="absolute left-1.5 top-1.5">{{ __('images.cover') }}</x-badge>
                            @endif
                        </button>
                        <span class="truncate text-sm" title="{{ $image->original_name }}">{{ $image->original_name }}</span>
                        <div class="flex items-center justify-between gap-2 text-sm">
                            @if ($isCover)
                                <span>{{ __('images.is_cover') }}</span>
                            @else
                                <button
                                    type="button"
                                    wire:click="setCover({{ $image->id }})"
                                    class="text-patina underline-offset-4 hover:underline"
                                    title="{{ __('images.set_cover_named', ['name' => $image->original_name]) }}"
                                >{{ __('images.set_cover') }}</button>
                            @endif
                            <button
                                type="button"
                                wire:click="deleteImage({{ $image->id }})"
                                wire:confirm="{{ __('images.delete_confirm', ['name' => $image->original_name]) }}"
                                class="rounded px-1 text-oxblood hover:bg-bg"
                                title="{{ __('images.delete_named', ['name' => $image->original_name]) }}"
                            >
                                <span aria-hidden="true">✕</span>
                                <span class="sr-only">{{ __('images.delete_named', ['name' => $image->original_name]) }}</span>
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-drop-zone
            model="newImages"
            :label="__('images.drop')"
            :button="__('images.browse')"
            :hint="__('images.formats')"
            accept=".jpg,.jpeg,.png,.webp"
            class="mt-4"
        />
        @error('newImages.*')
            <p class="mt-2 text-oxblood">{{ $message }}</p>
        @enderror
    </section>

    <div x-data="{ asking: false, toInbox: false }" class="seam mt-10 flex flex-col items-end gap-3 border-t-2 pt-4" data-pattern-delete>
        <button
            type="button"
            x-on:click="asking = true; $nextTick(() => $refs.confirmDelete.focus())"
            x-show="! asking"
            class="rounded px-2 py-1 text-sm text-oxblood underline-offset-4 hover:bg-bg hover:underline"
        >{{ __('patterns.delete.action') }}</button>
        <div
            x-cloak
            x-show="asking"
            x-on:keydown.escape="asking = false"
            role="alertdialog"
            aria-labelledby="delete-question"
            class="w-full rounded-md border-2 border-oxblood bg-surface p-4"
        >
            <p id="delete-question">{{ __('patterns.delete.confirm', ['title' => $pattern->title]) }}</p>
            <label class="mt-2 flex items-center gap-2" data-delete-to-inbox>
                <input type="checkbox" x-model="toInbox" class="size-4 accent-patina">
                {{ __('patterns.delete.to_inbox') }}
            </label>
            <div class="mt-3 flex flex-wrap gap-3">
                <button
                    type="button"
                    x-ref="confirmDelete"
                    x-on:click="$wire.deletePattern(toInbox)"
                    class="rounded-md bg-oxblood px-4 py-1.5 font-semibold text-surface hover:opacity-90"
                >{{ __('patterns.delete.confirm_action') }}</button>
                <button type="button" x-on:click="asking = false" class="text-patina underline-offset-4 hover:underline">
                    {{ __('patterns.delete.cancel') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Enlarged image --}}
    <div
        x-cloak
        x-show="enlarged"
        x-transition.opacity
        class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-3 bg-ink/80 p-6"
        role="dialog"
        aria-modal="true"
        x-on:click.self="enlarged = null"
    >
        <template x-if="enlarged">
            <img x-bind:src="enlarged.src" x-bind:alt="enlarged.name" class="max-h-[80vh] max-w-full rounded-md shadow-lg" x-bind:class="enlarged.checker && 'motif-checker p-4'">
        </template>
        <div class="flex flex-wrap justify-center gap-4">
            {{-- Motifs: each format on its own; images: the original. --}}
            <template x-for="download in (enlarged?.downloads ?? [])" x-bind:key="download.href">
                <a x-bind:href="download.href" class="rounded-md bg-surface px-3 py-1" x-text="download.label" data-motif-download></a>
            </template>
            <a x-show="enlarged?.original" x-bind:href="enlarged?.original" class="rounded-md bg-surface px-3 py-1">{{ __('images.original') }}</a>
            <button type="button" x-on:click="enlarged = null" class="rounded-md bg-brass px-3 py-1 font-semibold text-on-brass">{{ __('images.close') }}</button>
        </div>
    </div>
</div>
