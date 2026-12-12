<div class="mx-auto max-w-4xl">
    <div class="flex flex-wrap items-baseline justify-between gap-4">
        <h1 class="flex items-center gap-2 text-3xl">
            <x-icons.pin class="size-7 text-amber" />
            {{ __('hints.title') }}
        </h1>
        <label class="flex items-center gap-2">
            <input type="checkbox" wire:model.live="showDismissed" class="size-4 accent-patina">
            {{ __('hints.show_dismissed') }}
        </label>
    </div>
    <p class="mt-2 text-ink/75">{{ __('hints.intro') }}</p>

    @if ($patterns->isEmpty())
        <x-empty-state icon="pincushion" class="mt-12">{{ __('hints.empty') }}</x-empty-state>
    @else
        <ul class="mt-6 space-y-4">
            @foreach ($patterns as $pattern)
                <li wire:key="hint-pattern-{{ $pattern->id }}" class="seam rounded-md border-2 border-s-4 border-s-amber bg-surface p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-3">
                        <h2 class="font-sans text-lg font-semibold">
                            <a href="{{ route('patterns.show', $pattern) }}" class="hover:text-patina" wire:navigate>{{ $pattern->title }}</a>
                            @if ($pattern->manufacturer)
                                <span class="font-normal text-ink/75">· {{ $pattern->manufacturer->name }}</span>
                            @endif
                        </h2>
                        <a href="{{ route('patterns.edit', $pattern) }}" class="rounded-md bg-brass px-3 py-1 font-semibold text-on-brass hover:ring-2 hover:ring-copper" wire:navigate>
                            {{ __('patterns.edit.action') }}<span class="sr-only">: {{ $pattern->title }}</span>
                        </a>
                    </div>
                    <ul class="mt-2 space-y-1">
                        @foreach ($pattern->hints as $hint)
                            <li wire:key="hint-{{ $hint->id }}" class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <x-icons.pin class="size-4 shrink-0 text-amber" />
                                <span @class(['grow', 'text-ink/75 line-through' => $hint->dismissed_at])>
                                    <span class="font-semibold"><x-hint-label :hint="$hint" /></span>
                                    <span class="text-sm text-ink/75">– {{ __("hints.rules.{$hint->rule}.help") }}</span>
                                    @if ($hint->rule === 'cryptic_title' && ! $hint->dismissed_at)
                                        <x-title-suggestions :suggestions="$titleSuggestions[$pattern->id] ?? []" :args="[$pattern->id]" class="mt-1" />
                                    @endif
                                </span>
                                @if ($hint->dismissed_at)
                                    <button type="button" wire:click="restore({{ $hint->id }})" class="rounded px-2 py-0.5 text-sm text-patina hover:bg-bg">
                                        {{ __('hints.restore') }}
                                    </button>
                                @else
                                    <button type="button" wire:click="dismiss({{ $hint->id }})" class="rounded px-2 py-0.5 text-sm text-patina hover:bg-bg" title="{{ __('hints.dismiss_hint') }}">
                                        {{ __('hints.dismiss') }}
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    @endif
</div>
