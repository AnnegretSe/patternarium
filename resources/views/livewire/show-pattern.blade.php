<div class="mx-auto max-w-5xl" x-data="{ enlarged: null }" x-on:keydown.escape.window="enlarged = null">
    <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
        @if ($pattern->coverImage)
            <img
                data-pattern-cover
                src="{{ route('images.show', [$pattern->coverImage, 'large']) }}"
                alt="{{ $pattern->coverImage->original_name }}"
                class="w-full max-w-xs rounded-md bg-surface shadow-sm ring-1 ring-ink/10"
            >
        @elseif ($pattern->thumbnail_status === \App\Enums\ThumbnailStatus::Ready)
            <img
                data-pattern-cover
                src="{{ route('patterns.thumbnail', ['pattern' => $pattern, 'v' => $pattern->thumbnail_updated_at?->timestamp]) }}"
                alt=""
                class="w-full max-w-xs rounded-md bg-surface shadow-sm ring-1 ring-ink/10"
            >
        @endif

        <div>
            <p class="flex items-center gap-2">
                <x-craft-icon :craft="$pattern->craft" class="size-5" />
                {{ $pattern->craft->label() }}
            </p>
            <h1 class="mt-1 text-3xl">{{ $pattern->title }}</h1>
            @if ($pattern->manufacturer)
                <p data-pattern-manufacturer class="mt-1 text-lg text-ink/75">
                    <span class="sr-only">{{ __('manufacturers.field') }}:</span>
                    {{ $pattern->manufacturer->name }}
                </p>
            @endif
            @if ($categoryPaths !== [])
                <div class="mt-3">
                    <h2 class="sr-only">{{ __('categories.title') }}</h2>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($categoryPaths as $path)
                            <li>
                                <a
                                    href="{{ route('library', ['category' => last($path)->id]) }}"
                                    class="seam inline-block rounded-md border-2 px-2 py-0.5 text-sm hover:border-copper hover:text-patina"
                                    wire:navigate
                                >
                                    @foreach ($path as $step)
                                        @unless ($loop->first) <span aria-hidden="true">→</span><span class="sr-only">/</span> @endunless
                                        {{ $step->name }}
                                    @endforeach
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($hints->isNotEmpty())
                <div class="mt-4 rounded-md border-s-4 border-amber bg-surface px-4 py-3" aria-labelledby="hints-heading">
                    <h2 id="hints-heading" class="flex items-center gap-2 font-sans font-semibold">
                        <x-icons.pin class="size-4 text-amber" />{{ __('hints.title') }}
                    </h2>
                    <ul class="mt-1 space-y-1">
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
            <div class="mt-3" data-pattern-tags>
                <h2 class="sr-only">{{ __('tags.title') }}</h2>
                <ul class="flex flex-wrap items-center gap-2">
                    @foreach ($tags as $tag)
                        <li wire:key="pattern-tag-{{ $tag->id }}" class="flex items-center rounded-full text-sm ring-1 ring-ink/20 hover:ring-copper">
                            <a
                                href="{{ route('library', ['tag' => $tag->id]) }}"
                                class="py-0.5 ps-3 pe-1 hover:text-patina"
                                wire:navigate
                            >{{ $tag->name }}</a>
                            <button
                                type="button"
                                wire:click="removeTag({{ $tag->id }})"
                                class="rounded-full px-1.5 text-oxblood hover:bg-bg"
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
                                class="w-40 rounded-full border-2 border-ink/55 bg-bg px-3 py-0.5 text-sm focus:border-brass"
                                @error('tagInput') aria-invalid="true" aria-describedby="detail-tag-error" @enderror
                            >
                            <datalist id="detail-tag-suggestions">
                                @foreach ($tagSuggestions as $suggestion)
                                    <option value="{{ $suggestion }}"></option>
                                @endforeach
                            </datalist>
                            <button type="submit" class="rounded-full border-2 border-brass px-2 text-sm hover:bg-bg" title="{{ __('tags.add_to_pattern') }}">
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

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('patterns.edit', $pattern) }}"
                    class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper"
                    wire:navigate
                >{{ __('patterns.edit.action') }}</a>
                <div x-data="{ asking: false, toInbox: false }" class="contents">
                    <button
                        type="button"
                        x-on:click="asking = true; $nextTick(() => $refs.confirmDelete.focus())"
                        x-show="! asking"
                        class="rounded-md border-2 border-oxblood px-4 py-1 text-oxblood hover:bg-bg"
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
            </div>
        </div>
    </div>

    <section aria-labelledby="files-heading" class="seam mt-6 rounded-md border-2 bg-surface p-6">
        <h2 id="files-heading" class="text-xl">{{ __('files.title') }}</h2>

        @forelse ($groups as $group)
            <div class="mt-5 first-of-type:mt-3">
                <h3 class="font-sans text-sm font-semibold uppercase tracking-wider">
                    {{ $group['type']->label() }}
                    <span class="font-mono font-normal">({{ $group['files']->count() }})</span>
                </h3>
                <ul class="mt-1">
                    @foreach ($group['files'] as $file)
                        <li class="seam flex flex-wrap items-center gap-x-3 gap-y-1 border-b py-2 last:border-b-0" wire:key="file-{{ $file->id }}">
                            <span class="min-w-0 grow break-all">{{ $file->original_name }}</span>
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
            </div>
        @empty
            <p class="mt-2">{{ __('files.none') }}</p>
        @endforelse
    </section>

    <section aria-labelledby="images-heading" class="seam mt-6 rounded-md border-2 bg-surface p-6">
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

    <section aria-labelledby="comments-heading" class="seam mt-6 rounded-md border-2 bg-surface p-6">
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
                            <time datetime="{{ $comment->created_at->toIso8601String() }}" class="font-mono text-sm text-ink/75">
                                {{ $comment->created_at->locale(app()->getLocale())->isoFormat('LL') }}
                            </time>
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
            <img x-bind:src="enlarged.src" x-bind:alt="enlarged.name" class="max-h-[85vh] max-w-full rounded-md shadow-lg">
        </template>
        <div class="flex gap-4">
            <a x-bind:href="enlarged?.original" class="rounded-md bg-surface px-3 py-1">{{ __('images.original') }}</a>
            <button type="button" x-on:click="enlarged = null" class="rounded-md bg-brass px-3 py-1 font-semibold text-on-brass">{{ __('images.close') }}</button>
        </div>
    </div>
</div>
