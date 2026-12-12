@props(['status'])
{{-- Status on the detail page, switchable in place (release 2, ticket 04). Calls
     setStatus() on the surrounding Livewire component; choosing the pressed status
     again removes it. --}}
<div data-pattern-status {{ $attributes->class('flex flex-wrap items-center gap-2') }}>
    <span class="sr-only" id="pattern-status-label">{{ __('status.field') }}</span>
    <div role="group" aria-labelledby="pattern-status-label" class="flex flex-wrap gap-2">
        @foreach (\App\Enums\PatternStatus::cases() as $option)
            @php($pressed = $status === $option)
            <button
                type="button"
                data-status-option="{{ $option->value }}" aria-pressed="{{ $pressed ? 'true' : 'false' }}"
                wire:click="setStatus('{{ $option->value }}')"
                title="{{ __($pressed ? 'status.clear' : 'status.set', ['status' => $option->label()]) }}"
                @class([
                    'flex items-center gap-1.5 rounded-full px-3 py-1 text-sm ring-1',
                    'bg-brass font-semibold text-on-brass ring-brass-lo' => $pressed,
                    'text-ink/75 ring-ink/55 hover:text-ink hover:ring-copper' => ! $pressed,
                ])
            >
                <x-status-icon :status="$option" class="size-4" />
                {{ $option->label() }}
            </button>
        @endforeach
    </div>
</div>
