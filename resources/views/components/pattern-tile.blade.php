@props(['pattern', 'showCraft' => false, 'selected' => false, 'selecting' => false])
{{-- A tile looks like a pattern envelope: paper surface, image on top, small brass corner.
     A selected tile gets a stitch line around it (SPEC: Motive, Nahtlinie). --}}
<article
    data-pattern-tile
    data-pattern-item
    @if ($selected) data-selected @endif
    {{ $attributes->class([
        'group relative overflow-hidden rounded-md bg-surface shadow-sm ring-1 ring-ink/10 transition duration-150 hover:-translate-y-0.5 hover:ring-copper motion-reduce:hover:translate-y-0',
        'outline-2 outline-offset-2 outline-dashed outline-copper' => $selected,
    ]) }}
>
    <span class="tile-corner absolute right-0 top-0 size-4 bg-brass [clip-path:polygon(0_0,100%_0,100%_100%)]" aria-hidden="true"></span>

    @if ($pattern->has_open_hints)
        <span data-hint-pin class="absolute right-2 top-2 z-10 rounded-full bg-surface p-1 shadow-sm" title="{{ __('hints.tile') }}">
            <x-icons.pin class="size-5 text-amber" />
            <span class="sr-only">{{ __('hints.tile') }}</span>
        </span>
    @endif

    {{-- Top left: library icon (under "Alle") and, from release 2, the status mark. --}}
    <div class="absolute left-2 top-2 z-10 flex flex-col gap-1.5">
        @if ($showCraft)
            <span
                data-craft-icon
                class="rounded-full bg-surface p-1.5 shadow-sm"
                title="{{ $pattern->craft->label() }}"
            >
                <x-craft-icon :craft="$pattern->craft" class="size-5" />
                <span class="sr-only">{{ $pattern->craft->label() }}</span>
            </span>
        @endif
        <x-status-mark :status="$pattern->status" />
    </div>

    @if ($tileImage = $pattern->tileImage())
        <img
            data-tile-image
            src="{{ route('images.show', [$tileImage, 'tile']) }}"
            alt=""
            loading="lazy"
            class="aspect-[3/4] w-full bg-surface object-cover object-top"
        >
    @elseif ($pattern->thumbnail_status === \App\Enums\ThumbnailStatus::Ready)
        <img
            data-tile-image
            src="{{ route('patterns.thumbnail', ['pattern' => $pattern, 'v' => $pattern->thumbnail_updated_at?->timestamp]) }}"
            alt=""
            loading="lazy"
            class="aspect-[3/4] w-full bg-surface object-cover object-top"
        >
    @elseif ($pattern->thumbnail_status === \App\Enums\ThumbnailStatus::Pending)
        <div data-tile-pending class="flex aspect-[3/4] flex-col items-center justify-center gap-2 bg-bg/60">
            <x-icons.gear class="size-12 animate-[spin_4s_linear_infinite] text-brass" />
            <span class="text-sm text-ink/75">{{ __('library.tile_pending') }}</span>
        </div>
    @else
        <div
            data-tile-placeholder
            class="flex aspect-[3/4] flex-col items-center justify-center gap-2 bg-bg/60"
        >
            <x-icons.spool class="size-16 text-ink/40" />
            <span class="text-sm text-ink/75">{{ __('library.tile_placeholder') }}</span>
        </div>
    @endif

    <div class="seam border-t-2 px-3 py-2">
        <h2 data-tile-title class="heading-plain line-clamp-2 text-[1.05rem] leading-snug">
            {{-- The stretched link makes the whole tile clickable. --}}
            <a href="{{ route('patterns.show', $pattern) }}" data-nav-item class="after:absolute after:inset-0" wire:navigate>
                {{ $pattern->title }}
            </a>
        </h2>
        @if ($pattern->manufacturer)
            <p data-tile-manufacturer class="truncate text-sm text-ink/75">{{ $pattern->manufacturer->name }}</p>
        @endif
    </div>

    {{-- Above the stretched link; shown on hover and focus, or always once something is selected. --}}
    <label
        @class([
            'absolute bottom-2 right-2 z-10 flex rounded bg-surface p-1 shadow-sm',
            'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100' => ! $selecting,
        ])
    >
        <input type="checkbox" value="{{ $pattern->id }}" wire:model.live="selected" data-select class="size-4 accent-patina">
        <span class="sr-only">{{ __('library.bulk.select', ['title' => $pattern->title]) }}</span>
    </label>
</article>
