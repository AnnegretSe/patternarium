<div class="mx-auto max-w-4xl">
    <div class="flex flex-wrap items-baseline justify-between gap-4">
        <h1 class="text-3xl">{{ __('categories.manage.title') }}</h1>
        <a href="{{ route('settings') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
            {{ __('categories.manage.back') }}
        </a>
    </div>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md border-l-4 border-patina bg-surface px-4 py-3">{{ session('status') }}</p>
    @endif

    <nav aria-label="{{ __('patterns.fields.craft') }}" class="mt-6 flex flex-wrap items-center gap-3">
        @foreach ($crafts as $craftOption)
            <a
                href="{{ route('categories.index', ['craft' => $craftOption->value]) }}"
                @if ($craftOption === $selectedCraft) aria-current="page" @endif
                class="flex items-center gap-2 rounded-md border-2 border-ink/55 px-4 py-2 aria-[current=page]:border-brass aria-[current=page]:bg-brass aria-[current=page]:text-on-brass"
                wire:navigate
            >
                <x-craft-icon :craft="$craftOption" class="size-5" />
                {{ $craftOption->label() }}
            </a>
        @endforeach
        <a
            href="{{ route('categories.create', ['craft' => $selectedCraft->value]) }}"
            class="ms-auto rounded-md bg-brass px-4 py-2 font-semibold text-on-brass hover:ring-2 hover:ring-copper"
            wire:navigate
        >{{ __('categories.manage.new') }}</a>
    </nav>

    @error('delete')
        <div role="alert" class="mt-6 rounded-md border-l-4 border-oxblood bg-surface px-4 py-3">
            @foreach ($errors->get('delete') as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @enderror

    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-4">
        @if ($rows === [])
            <p class="text-ink/75">{{ __('categories.none') }}</p>
        @else
            <ul>
                @foreach ($rows as $row)
                    @php($category = $row['category'])
                    @php($count = $patternCounts[$category->id] ?? 0)
                    <li
                        wire:key="category-{{ $category->id }}"
                        data-category="{{ $category->id }}"
                        data-pattern-count="{{ $category->id }}:{{ $count }}"
                        @class([
                            'seam border-b py-2 last:border-b-0',
                            'ps-6' => $row['depth'] === 1,
                            'ps-12' => $row['depth'] === 2,
                            'ps-16' => $row['depth'] >= 3,
                        ])
                    >
                        @if ($editingId === $category->id)
                            <form wire:submit="saveEdit" class="grid gap-3 sm:grid-cols-2" novalidate>
                                <div>
                                    <label for="edit-de" class="text-sm font-semibold">{{ __('categories.fields.name_de') }}</label>
                                    <input id="edit-de" type="text" lang="de" wire:model="editDe" maxlength="255" autocomplete="off"
                                        class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-2 py-1 focus:border-brass">
                                    @error('editDe') <p class="mt-1 text-oxblood">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="edit-en" class="text-sm font-semibold">{{ __('categories.fields.name_en') }}</label>
                                    <input id="edit-en" type="text" lang="en" wire:model="editEn" maxlength="255" autocomplete="off"
                                        class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-2 py-1 focus:border-brass">
                                    @error('editEn') <p class="mt-1 text-oxblood">{{ $message }}</p> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="edit-parent" class="text-sm font-semibold">{{ __('categories.fields.parent') }}</label>
                                    <select id="edit-parent" wire:model="editParent" class="mt-1 block w-full rounded-md border-2 border-ink/55 bg-bg px-2 py-1">
                                        <option value="">{{ __('categories.fields.top_level') }}</option>
                                        @foreach ($parentOptions as $option)
                                            <option value="{{ $option['category']->id }}">{{ str_repeat('  ', $option['depth']) }}{{ $option['category']->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('editParent') <p class="mt-1 text-oxblood">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex items-center justify-end gap-4 sm:col-span-2">
                                    <button type="button" wire:click="cancelEdit" class="text-patina underline-offset-4 hover:underline">
                                        {{ __('categories.manage.cancel') }}
                                    </button>
                                    <button type="submit" class="rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                                        {{ __('categories.manage.save') }}
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span @class(['font-semibold' => $row['depth'] === 0])>{{ $category->name }}</span>
                                @php($other = app()->getLocale() === 'en' ? $category->name_de : $category->name_en)
                                @if (filled($other) && $other !== $category->name)
                                    <span class="text-sm text-ink/75">· {{ $other }}</span>
                                @endif
                                <span class="font-mono text-sm text-ink/75">{{ trans_choice('categories.manage.pattern_count', $count) }}</span>

                                <span class="ms-auto flex items-center gap-1">
                                    <button type="button" wire:click="moveUp({{ $category->id }})" class="rounded px-2 py-1 hover:bg-bg"
                                        title="{{ __('categories.manage.move_up', ['name' => $category->name]) }}">
                                        <span aria-hidden="true">↑</span>
                                        <span class="sr-only">{{ __('categories.manage.move_up', ['name' => $category->name]) }}</span>
                                    </button>
                                    <button type="button" wire:click="moveDown({{ $category->id }})" class="rounded px-2 py-1 hover:bg-bg"
                                        title="{{ __('categories.manage.move_down', ['name' => $category->name]) }}">
                                        <span aria-hidden="true">↓</span>
                                        <span class="sr-only">{{ __('categories.manage.move_down', ['name' => $category->name]) }}</span>
                                    </button>
                                    <a href="{{ route('categories.create', ['parent' => $category->id]) }}" class="rounded px-2 py-1 text-patina hover:bg-bg" wire:navigate>
                                        {{ __('categories.manage.add_child') }}<span class="sr-only">: {{ $category->name }}</span>
                                    </a>
                                    <button type="button" wire:click="edit({{ $category->id }})" class="rounded px-2 py-1 text-patina hover:bg-bg">
                                        {{ __('categories.manage.edit') }}<span class="sr-only">: {{ $category->name }}</span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="delete({{ $category->id }})"
                                        wire:confirm="{{ __('categories.manage.delete_confirm', ['name' => $category->name]) }}"
                                        class="rounded px-2 py-1 text-oxblood hover:bg-bg"
                                    >
                                        {{ __('categories.manage.delete') }}<span class="sr-only">: {{ $category->name }}</span>
                                    </button>
                                </span>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
