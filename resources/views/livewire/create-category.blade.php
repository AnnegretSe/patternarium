<div class="mx-auto max-w-2xl">
    <h1 class="text-3xl">{{ __('categories.create.title') }}</h1>

    <form wire:submit="save" class="rivets seam mt-6 space-y-6 rounded-md border-2 bg-surface p-6" novalidate>
        <fieldset>
            <legend class="font-semibold">{{ __('patterns.fields.craft') }}</legend>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($crafts as $craftOption)
                    <label class="flex cursor-pointer items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 has-checked:border-brass has-checked:bg-brass has-checked:text-on-brass">
                        <input type="radio" name="craft" value="{{ $craftOption->value }}" wire:model.live="craft" class="accent-patina">
                        <x-craft-icon :craft="$craftOption" class="size-5" />
                        {{ $craftOption->label() }}
                    </label>
                @endforeach
            </div>
            @error('craft')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="parent" class="font-semibold">{{ __('categories.fields.parent') }}</label>
            <select
                id="parent"
                wire:model="parentId"
                class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2"
                @disabled($parentOptions === [])
            >
                <option value="">{{ __('categories.fields.top_level') }}</option>
                @foreach ($parentOptions as $row)
                    <option value="{{ $row['category']->id }}">{{ str_repeat('  ', $row['depth']) }}{{ $row['category']->name }}</option>
                @endforeach
            </select>
            @error('parentId')
                <p class="mt-2 text-oxblood">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name-de" class="font-semibold">{{ __('categories.fields.name_de') }}</label>
                <input id="name-de" type="text" lang="de" wire:model="nameDe" maxlength="255" autocomplete="off"
                    class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass">
                @error('nameDe')
                    <p class="mt-2 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="name-en" class="font-semibold">{{ __('categories.fields.name_en') }}</label>
                <input id="name-en" type="text" lang="en" wire:model="nameEn" maxlength="255" autocomplete="off"
                    class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass">
                @error('nameEn')
                    <p class="mt-2 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
            <p class="text-sm text-ink/75 sm:col-span-2">{{ __('categories.fields.name_hint') }}</p>
        </div>

        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('categories.index', ['craft' => $craft ?: null]) }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                {{ __('categories.create.cancel') }}
            </a>
            <button type="submit" class="rounded-md bg-brass px-5 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                {{ __('categories.create.save') }}
            </button>
        </div>
    </form>
</div>
