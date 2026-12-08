@props(['src', 'downloadUrl', 'backUrl', 'backLabel', 'name'])
{{-- Full-page pdf.js viewer (resources/js/pdf-viewer.js), shared by pattern and inbox files. --}}
<div
    data-pdf-viewer
    data-src="{{ $src }}"
    data-assets="{{ asset('vendor/pdfjs') }}/"
    class="-mx-6 -my-8 flex h-[calc(100vh-4.25rem)] flex-col"
    wire:ignore
>
    <div class="seam flex flex-wrap items-center gap-x-4 gap-y-2 border-b-2 bg-surface px-6 py-2">
        <a href="{{ $backUrl }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>
            ← {{ $backLabel }}
        </a>
        <h1 class="min-w-0 grow truncate font-sans font-semibold">{{ $name }}</h1>

        <div class="flex items-center gap-1" role="toolbar" aria-label="{{ $name }}">
            <button type="button" data-action="previous" class="rounded px-2 py-1 hover:bg-bg" title="{{ __('files.viewer.previous') }}">
                <span aria-hidden="true">‹</span><span class="sr-only">{{ __('files.viewer.previous') }}</span>
            </button>
            <span class="font-mono text-sm" aria-live="polite">
                {{ __('files.viewer.page') }} <span data-page>–</span> {{ __('files.viewer.of') }} <span data-pages>–</span>
            </span>
            <button type="button" data-action="next" class="rounded px-2 py-1 hover:bg-bg" title="{{ __('files.viewer.next') }}">
                <span aria-hidden="true">›</span><span class="sr-only">{{ __('files.viewer.next') }}</span>
            </button>

            <span class="mx-2 h-5 border-l border-ink/30" aria-hidden="true"></span>

            <button type="button" data-action="zoom-out" class="rounded px-2 py-1 font-mono hover:bg-bg" title="{{ __('files.viewer.zoom_out') }}">
                <span aria-hidden="true">−</span><span class="sr-only">{{ __('files.viewer.zoom_out') }}</span>
            </button>
            <span data-zoom class="w-14 text-center font-mono text-sm">100 %</span>
            <button type="button" data-action="zoom-in" class="rounded px-2 py-1 font-mono hover:bg-bg" title="{{ __('files.viewer.zoom_in') }}">
                <span aria-hidden="true">+</span><span class="sr-only">{{ __('files.viewer.zoom_in') }}</span>
            </button>
            <button type="button" data-action="fit-width" class="rounded px-2 py-1 text-sm hover:bg-bg">{{ __('files.viewer.fit_width') }}</button>
            <button type="button" data-action="fit-page" class="rounded px-2 py-1 text-sm hover:bg-bg">{{ __('files.viewer.fit_page') }}</button>

            <span class="mx-2 h-5 border-l border-ink/30" aria-hidden="true"></span>

            <a href="{{ $downloadUrl }}" class="rounded-md bg-brass px-3 py-1 font-semibold text-on-brass hover:ring-2 hover:ring-copper">
                {{ __('files.download') }}
            </a>
        </div>
    </div>

    <div class="relative grow bg-bg">
        <p data-status role="status" class="absolute inset-x-0 top-8 text-center">{{ __('files.viewer.loading') }}</p>
        <p data-error hidden role="alert" class="absolute inset-x-0 top-8 text-center text-oxblood">{{ __('files.viewer.error') }}</p>
        {{-- pdf.js needs an absolutely positioned scroll container. --}}
        <div data-pdf-container class="absolute inset-0 overflow-auto">
            <div class="pdfViewer"></div>
        </div>
    </div>
</div>
