<div class="mx-auto max-w-2xl">
    <h1 class="text-3xl">{{ __('tags.create.title') }}</h1>
    <p class="mt-2 text-ink/75">{{ __('tags.create.intro') }}</p>

    <form wire:submit="save" class="rivets seam mt-6 space-y-6 rounded-md border-2 bg-surface p-6" novalidate>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name-de" class="font-semibold">{{ __('categories.fields.name_de') }}</label>
                <input id="name-de" type="text" lang="de" wire:model="nameDe" maxlength="100" autocomplete="off"
                    class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass">
                @error('nameDe')
                    <p class="mt-2 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="name-en" class="font-semibold">{{ __('categories.fields.name_en') }}</label>
                <input id="name-en" type="text" lang="en" wire:model="nameEn" maxlength="100" autocomplete="off"
                    class="mt-2 block w-full rounded-md border-2 border-ink/55 bg-bg px-3 py-2 focus:border-brass">
                @error('nameEn')
                    <p class="mt-2 text-oxblood">{{ $message }}</p>
                @enderror
            </div>
            <p class="text-sm text-ink/75 sm:col-span-2">{{ __('categories.fields.name_hint') }}</p>
        </div>

        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('library') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
                {{ __('tags.create.cancel') }}
            </a>
            <button type="submit" class="rounded-md bg-brass px-5 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                {{ __('tags.create.save') }}
            </button>
        </div>
    </form>
</div>
