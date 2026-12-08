{{-- "+" menu in the header (SPEC: Oberfläche). --}}
<div
    class="relative"
    data-plus-menu
    x-data="{ open: false }"
    x-on:keydown.escape.window="open = false"
    x-on:click.outside="open = false"
>
    <button
        type="button"
        class="flex size-10 items-center justify-center rounded-full bg-brass text-on-brass shadow-sm hover:ring-2 hover:ring-copper"
        aria-haspopup="menu"
        x-bind:aria-expanded="open.toString()"
        aria-expanded="false"
        x-on:click="open = !open"
        title="{{ __('layout.plus.open') }}"
    >
        <x-icons.plus class="size-6" />
        <span class="sr-only">{{ __('layout.plus.open') }}</span>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.origin.top.right
        role="menu"
        class="seam absolute right-0 z-20 mt-2 w-64 rounded-md border bg-surface py-1 shadow-lg"
    >
        <a
            href="{{ route('patterns.create') }}"
            role="menuitem"
            class="block px-4 py-2 hover:bg-bg"
            wire:navigate
        >
            {{ __('layout.plus.pattern') }}
        </a>
        <a
            href="{{ route('import') }}"
            role="menuitem"
            class="block px-4 py-2 hover:bg-bg"
            wire:navigate
        >
            {{ __('layout.plus.import_folder') }}
        </a>
        <a
            href="{{ route('inbox') }}"
            role="menuitem"
            class="block px-4 py-2 hover:bg-bg"
            wire:navigate
        >
            {{ __('layout.plus.inbox_files') }}
        </a>
        <a
            href="{{ route('categories.create') }}"
            role="menuitem"
            class="block px-4 py-2 hover:bg-bg"
            wire:navigate
        >
            {{ __('layout.plus.category') }}
        </a>
        <a
            href="{{ route('tags.create') }}"
            role="menuitem"
            class="block px-4 py-2 hover:bg-bg"
            wire:navigate
        >
            {{ __('layout.plus.tag') }}
        </a>
    </div>
</div>
