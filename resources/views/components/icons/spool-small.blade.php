{{-- Small thread spool for the difficulty scale: wound with thread when filled, an empty core otherwise. --}}
@props(['filled' => true])
<svg {{ $attributes }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true">
    <rect x="2" y="1.5" width="12" height="3" rx="1" @if ($filled) fill="currentColor" @endif />
    <rect x="2" y="15.5" width="12" height="3" rx="1" @if ($filled) fill="currentColor" @endif />
    @if ($filled)
        <rect x="3.5" y="4.5" width="9" height="11" fill="currentColor" stroke="none" />
        <path d="M3.5 7.5l9 1.5M3.5 11l9 1.5" class="text-bg" stroke="currentColor" stroke-width="1" />
    @else
        <path d="M6 4.5v11M10 4.5v11" />
    @endif
</svg>
