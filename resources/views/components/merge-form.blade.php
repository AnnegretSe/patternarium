@props(['id', 'title', 'entries', 'sourceModel', 'targetModel', 'action', 'confirm', 'hint' => null])
{{-- One "source → target" merge form; the confirmation names the number of patterns that move. --}}
<section aria-labelledby="{{ $id }}-heading" class="rivets seam mt-6 rounded-md border-2 bg-surface p-6">
    <h2 id="{{ $id }}-heading" class="label-plate text-xl">{{ $title }}</h2>
    @if ($hint)
        <p class="mt-1 text-sm text-ink/75">{{ $hint }}</p>
    @endif
    <form wire:submit="{{ $action }}" @if ($confirm) wire:confirm="{{ $confirm }}" @endif class="mt-4 grid items-end gap-4 sm:grid-cols-[1fr_auto_1fr_auto]" novalidate>
        <div>
            <label for="{{ $id }}-source" class="text-sm font-semibold">{{ __('merge.source') }}</label>
            <select id="{{ $id }}-source" wire:model.live="{{ $sourceModel }}" class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5">
                <option value="">{{ __('merge.choose') }}</option>
                @foreach ($entries as $entry)
                    <option value="{{ $entry['id'] }}">{{ $entry['label'] }}</option>
                @endforeach
            </select>
            @error($sourceModel) <p class="mt-1 text-oxblood">{{ $message }}</p> @enderror
        </div>
        <span class="pb-2 text-xl text-ink/50" aria-hidden="true">→</span>
        <div>
            <label for="{{ $id }}-target" class="text-sm font-semibold">{{ __('merge.target') }}</label>
            <select id="{{ $id }}-target" wire:model.live="{{ $targetModel }}" class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5">
                <option value="">{{ __('merge.choose') }}</option>
                @foreach ($entries as $entry)
                    <option value="{{ $entry['id'] }}">{{ $entry['label'] }}</option>
                @endforeach
            </select>
            @error($targetModel) <p class="mt-1 text-oxblood">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
            {{ __('merge.action') }}
        </button>
    </form>
</section>
