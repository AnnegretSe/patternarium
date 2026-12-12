{{-- Ticket 05: difficulty as one to three filled spools out of three, always with its label as text.
     With :show-label="false" the label is only for screen readers and the tooltip (compact list column).
     Inside a checked option (label.group with a checked radio) the spools switch to on-brass. --}}
@props(['difficulty', 'showLabel' => true])
@php
    /** @var \App\Enums\Difficulty $difficulty */
    $count = $difficulty->spools();
@endphp
<span {{ $attributes->class('inline-flex items-center gap-2') }} data-spools="{{ $count }}" @unless ($showLabel) title="{{ $difficulty->label() }}" @endunless>
    <span class="flex items-center gap-0.5" aria-hidden="true">
        @for ($i = 1; $i <= \App\Enums\Difficulty::maxSpools(); $i++)
            <x-icons.spool-small :filled="$i <= $count" :class="$i <= $count ? 'h-5 w-4 text-copper group-has-checked:text-on-brass' : 'h-5 w-4 text-ink/35 group-has-checked:text-on-brass/40'" />
        @endfor
    </span>
    <span @class(['sr-only' => ! $showLabel])>{{ $difficulty->label() }}</span>
</span>
