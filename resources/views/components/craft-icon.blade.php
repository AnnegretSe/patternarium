@props(['craft'])
{{-- Monochrome library icons (SPEC: Motive). Decorative; the label is always given next to it or via sr-only text. --}}
<svg {{ $attributes }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($craft)
        @case(\App\Enums\Craft::Sewing)
            {{-- Small sewing machine: arm with head and needle, spool pin, hand wheel, base plate --}}
            <path d="M16 18.5V8.5H8.5v3h-4V6.5a2 2 0 0 1 2-2h11.5a2 2 0 0 1 2 2v12" />
            <path d="M6.5 11.5v3.5" />
            <path d="M5 15.5h3" />
            <rect x="2.5" y="18.5" width="19" height="2.5" rx="1" />
            <path d="M12.5 4.5V2.5M11 2.5h3" />
            <circle cx="18" cy="12" r="1.2" />
            @break
        @case(\App\Enums\Craft::Knitting)
            {{-- Two crossed knitting needles with knobs --}}
            <path d="M5 21 18 4" />
            <path d="M19 21 6 4" />
            <circle cx="18.6" cy="3.2" r="1.3" />
            <circle cx="5.4" cy="3.2" r="1.3" />
            <path d="M8 14.5c1.5 1.5 6.5 1.5 8 0" stroke-dasharray="2 1.5" />
            @break
        @case(\App\Enums\Craft::Crochet)
            {{-- Crochet hook: shaft, thumb rest, hook at the tip --}}
            <path d="M6 21 17 6" />
            <path d="M17 6c.8-1.1 2-2.6 1-3.3-.8-.6-1.6.2-1.2 1" />
            <path d="M10.5 15.2l-1.8-1.3 2.2-3 1.8 1.3z" />
            @break
    @endswitch
</svg>
