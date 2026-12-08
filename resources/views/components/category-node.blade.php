@props(['category', 'tree', 'activeId' => null, 'openIds' => [], 'urlFor' => null])
{{-- One entry of the sidebar tree; renders its subcategories recursively. --}}
@php
    $children = $tree->children($category);
    $open = in_array($category->id, $openIds, true);
    $current = $category->id === $activeId;
@endphp
<li x-data="{ open: @js($open) }">
    <div class="flex items-center gap-1">
        @if ($children->isNotEmpty())
            <button
                type="button"
                x-on:click="open = ! open"
                x-bind:aria-expanded="open.toString()"
                aria-expanded="{{ $open ? 'true' : 'false' }}"
                class="rounded p-0.5 hover:bg-surface"
                title="{{ __('categories.expand', ['name' => $category->name]) }}"
            >
                <svg viewBox="0 0 16 16" class="size-4 transition-transform" x-bind:class="open && 'rotate-90'" aria-hidden="true">
                    <path d="M6 3l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span class="sr-only">{{ __('categories.expand', ['name' => $category->name]) }}</span>
            </button>
        @else
            <span class="w-5 shrink-0" aria-hidden="true"></span>
        @endif
        <a
            href="{{ $urlFor ? $urlFor($category->id) : route('library', ['category' => $category->id]) }}"
            @if ($current) aria-current="page" @endif
            class="rounded px-1 py-0.5 hover:bg-surface hover:text-patina aria-[current=page]:bg-surface aria-[current=page]:font-semibold aria-[current=page]:text-copper"
            wire:navigate
        >{{ $category->name }}</a>
    </div>
    @if ($children->isNotEmpty())
        <ul x-show="open" @unless ($open) x-cloak @endunless class="ms-5">
            @foreach ($children as $child)
                <x-category-node :category="$child" :tree="$tree" :active-id="$activeId" :open-ids="$openIds" :url-for="$urlFor" />
            @endforeach
        </ul>
    @endif
</li>
