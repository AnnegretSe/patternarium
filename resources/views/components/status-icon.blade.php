@props(['status'])
{{-- Monochrome status symbols (release 2, ticket 04): bookmark = want to make, needle and
     thread = in progress, tick = done. Decorative; the label is always given as text. --}}
<svg {{ $attributes }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($status)
        @case(\App\Enums\PatternStatus::WantToMake)
            {{-- Bookmark --}}
            <path d="M7 3.5h10a1 1 0 0 1 1 1v16l-6-4-6 4v-16a1 1 0 0 1 1-1z" />
            @break
        @case(\App\Enums\PatternStatus::InProgress)
            {{-- Sewing needle with eye, thread looping through it --}}
            <path d="M5 19 17.5 6.5" />
            <path d="M17.5 6.5l1.8-1.8a1.3 1.3 0 0 0-1.8-1.8l-1.8 1.8" />
            <path d="M16.8 5.2c-3 0-6 1.2-6.3 4.3-.3 3 3.3 3.6 3 6.5-.2 2.3-2.6 3.6-5 4" />
            @break
        @case(\App\Enums\PatternStatus::Done)
            {{-- Tick --}}
            <path d="M4.5 12.5l5 5 10-11" stroke-width="2.4" />
            @break
    @endswitch
</svg>
