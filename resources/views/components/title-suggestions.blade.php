{{-- Release 2, ticket 01: title suggestions from the instructions PDF as choice buttons.
     $action is the Livewire call that takes one, e.g. "useTitleSuggestion" in the form. --}}
@props(['suggestions', 'action' => 'useTitleSuggestion', 'args' => []])

@if ($suggestions !== [])
    <span {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }} data-title-suggestions>
        <span class="text-sm text-ink/75">{{ __('title_suggestions.label') }}</span>
        @foreach ($suggestions as $suggestion)
            <button
                type="button"
                data-title-suggestion
                wire:click="{{ $action }}({{ collect([...$args, $suggestion])->map(fn ($arg) => \Illuminate\Support\Js::from($arg)->toHtml())->implode(', ') }})"
                title="{{ __('title_suggestions.use', ['title' => $suggestion]) }}"
                class="rounded-full border-2 border-brass px-3 py-0.5 text-sm hover:bg-bg"
            >{{ $suggestion }}</button>
        @endforeach
    </span>
@endif
