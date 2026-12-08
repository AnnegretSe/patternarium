@props(['hint'])
{{-- The title of a hint; a possible duplicate names and links the other pattern. --}}
@if ($hint->related_pattern_id && $hint->relatedPattern)
    {{ __("hints.rules.{$hint->rule}.title") }}:
    <a href="{{ route('patterns.show', $hint->relatedPattern) }}" class="text-patina underline underline-offset-4" wire:navigate>{{ $hint->relatedPattern->title }}</a>
@else
    {{ __("hints.rules.{$hint->rule}.title") }}
@endif
