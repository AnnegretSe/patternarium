<nav aria-label="{{ __('library.switcher') }}" class="flex rounded-full border-2 border-brass p-0.5">
    @foreach ($crafts as $craft)
        <button
            type="button"
            wire:click="select('{{ $craft->value }}')"
            aria-pressed="{{ $current === $craft ? 'true' : 'false' }}"
            @class([
                'flex items-center gap-1.5 rounded-full px-3 py-1',
                'bg-brass font-semibold text-on-brass' => $current === $craft,
                'hover:bg-bg' => $current !== $craft,
            ])
        >
            <x-craft-icon :craft="$craft" class="size-4" data-library-switch-icon />
            {{ $craft->label() }}
        </button>
    @endforeach
    <button
        type="button"
        wire:click="select('{{ \App\Support\SelectedLibrary::ALL }}')"
        aria-pressed="{{ $current === null ? 'true' : 'false' }}"
        @class([
            'rounded-full px-3 py-1',
            'bg-brass font-semibold text-on-brass' => $current === null,
            'hover:bg-bg' => $current !== null,
        ])
    >
        {{ __('library.all') }}
    </button>
</nav>
