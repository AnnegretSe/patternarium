@props(['model', 'label', 'button', 'hint' => null, 'accept' => null, 'multiple' => true, 'purpose' => null])
{{-- Drag & drop plus a "browse" button. Files go up in pieces (chunked-upload.js) and land
     in the Livewire property $model like a normal upload. Progress shows as a tape measure. --}}
<div
    {{ $attributes->class('seam flex flex-col items-center gap-2 rounded-md border-2 px-6 py-6 text-center') }}
    data-chunked-upload="{{ $model }}"
    x-data="chunkedUpload(@js([
        'model' => $model,
        'url' => route('uploads.store'),
        'purpose' => $purpose,
        'texts' => [
            'fileOf' => __('uploads.file_of'),
            'failed' => __('uploads.failed'),
            'network' => __('uploads.network'),
            'cancelled' => __('uploads.cancelled'),
        ],
    ]))"
    x-bind:class="over && 'border-brass bg-bg'"
    x-on:dragover.prevent="over = true"
    x-on:dragleave.prevent="over = false"
    x-on:drop.prevent="over = false; upload($event.dataTransfer.files)"
>
    <p>{{ $label }}</p>
    <p class="text-sm">{{ __('files.or') }}</p>
    <label class="cursor-pointer rounded-md border-2 border-brass px-4 py-1.5 font-semibold hover:bg-bg focus-within:outline-2 focus-within:outline-patina">
        {{ $button }}
        <input
            type="file"
            @if ($multiple) multiple @endif
            class="sr-only"
            x-on:change="upload($event.target.files); $event.target.value = ''"
            x-bind:disabled="uploading"
            @if ($accept) accept="{{ $accept }}" @endif
        >
    </label>
    @if ($hint)
        <p class="text-sm">{{ $hint }}</p>
    @endif

    <div x-cloak x-show="uploading" class="mt-2 w-full max-w-xl text-start">
        <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
            <span class="min-w-0 truncate"><span x-text="fileText"></span>: <span x-text="name"></span></span>
            <span class="font-mono" x-text="sizeText"></span>
        </div>
        <div
            class="tape-measure mt-1"
            role="progressbar"
            aria-label="{{ __('uploads.progress_label') }}"
            aria-valuemin="0"
            aria-valuemax="100"
            x-bind:aria-valuenow="percent"
            x-bind:aria-valuetext="percent + ' % · ' + sizeText"
        >
            <div class="tape-measure-fill" x-bind:style="{ width: percent + '%' }"></div>
        </div>
        <div class="mt-1 flex items-center justify-between gap-2">
            <span class="font-mono text-sm" x-text="percent + ' %'"></span>
            <button type="button" x-on:click="cancel()" class="rounded px-2 py-1 text-sm text-oxblood hover:bg-bg">
                {{ __('uploads.cancel') }}
            </button>
        </div>
    </div>
    <p x-cloak x-show="message" x-text="message" role="status" class="text-sm text-oxblood"></p>
</div>
