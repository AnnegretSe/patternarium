@props(['icon' => 'spool', 'title' => null])
{{-- An empty list with a small illustration (SPEC: Motive, Garnrolle / Nadelkissen). --}}
<div {{ $attributes->merge(['class' => 'mx-auto flex max-w-md flex-col items-center text-center']) }} data-empty-state="{{ $icon }}">
    @if ($icon === 'pincushion')
        <x-icons.pincushion class="size-20 text-brass" />
    @else
        <x-icons.spool class="size-20 text-brass" />
    @endif
    @if ($title)
        <h2 class="mt-4 text-2xl">{{ $title }}</h2>
    @endif
    <div class="mt-2 text-ink/75">{{ $slot }}</div>
</div>
