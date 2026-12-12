{{-- Release 2, ticket 08: status (the current person's) and difficulty for every selected pattern. --}}
@php($clear = \App\Livewire\Library::BULK_CLEAR)
{{-- The note on "your own status" only matters once there is more than one person. --}}
@php($severalPeople = \App\Models\User::count() > 1)
<form wire:submit="setBulkStatus" class="flex flex-col gap-1" data-bulk-status>
    <label for="bulk-status" class="text-sm font-semibold">{{ __('library.bulk.status') }}</label>
    <div class="flex gap-2">
        <select id="bulk-status" wire:model="bulkStatus" @if ($severalPeople) aria-describedby="bulk-status-hint" @endif class="min-w-0 grow rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5">
            <option value="">{{ __('library.bulk.choose_value') }}</option>
            @foreach (\App\Enums\PatternStatus::cases() as $status)
                <option value="{{ $status->value }}">{{ $status->label() }}</option>
            @endforeach
            <option value="{{ $clear }}">{{ __('library.bulk.remove_status') }}</option>
        </select>
        <button type="submit" class="rounded-md bg-brass px-3 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('library.bulk.apply') }}</button>
    </div>
    @if ($severalPeople)
        <p id="bulk-status-hint" class="text-sm text-ink/75">{{ __('library.bulk.status_hint') }}</p>
    @endif
    @error('bulkStatus') <p class="text-oxblood">{{ $message }}</p> @enderror
</form>
<form wire:submit="setBulkDifficulty" class="flex flex-col gap-1" data-bulk-difficulty>
    <label for="bulk-difficulty" class="text-sm font-semibold">{{ __('library.bulk.difficulty') }}</label>
    <div class="flex gap-2">
        <select id="bulk-difficulty" wire:model="bulkDifficulty" class="min-w-0 grow rounded-md border-2 border-ink/55 bg-bg px-2 py-1.5">
            <option value="">{{ __('library.bulk.choose_value') }}</option>
            @foreach (\App\Enums\Difficulty::cases() as $difficulty)
                <option value="{{ $difficulty->value }}">{{ $difficulty->label() }}</option>
            @endforeach
            <option value="{{ $clear }}">{{ __('library.bulk.remove_difficulty') }}</option>
        </select>
        <button type="submit" class="rounded-md bg-brass px-3 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">{{ __('library.bulk.apply') }}</button>
    </div>
    @error('bulkDifficulty') <p class="text-oxblood">{{ $message }}</p> @enderror
</form>
