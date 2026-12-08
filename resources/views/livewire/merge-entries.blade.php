<div class="mx-auto max-w-4xl">
    <div class="flex flex-wrap items-baseline justify-between gap-4">
        <h1 class="text-3xl">{{ __('merge.title') }}</h1>
        <a href="{{ route('settings') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
            {{ __('merge.back') }}
        </a>
    </div>
    <p class="mt-2 text-ink/75">{{ __('merge.intro') }}</p>

    @if ($status !== '')
        <p role="status" class="mt-6 rounded-md border-l-4 border-patina bg-surface px-4 py-3">{{ $status }}</p>
    @endif

    <x-merge-form
        id="manufacturers"
        :title="__('merge.manufacturers')"
        :entries="$manufacturers"
        source-model="manufacturerSource"
        target-model="manufacturerTarget"
        action="mergeManufacturers"
        :confirm="$manufacturerConfirm"
    />

    <x-merge-form
        id="tags"
        :title="__('merge.tags')"
        :entries="$tags"
        source-model="tagSource"
        target-model="tagTarget"
        action="mergeTags"
        :confirm="$tagConfirm"
        :hint="__('merge.tag_hint')"
    />
</div>
