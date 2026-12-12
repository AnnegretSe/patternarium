<div class="mx-auto max-w-xl">
    <p class="text-sm">
        <a href="{{ route('settings') }}" class="text-patina underline-offset-4 hover:underline" wire:navigate>{{ __('settings.title') }}</a>
    </p>
    <h1 class="mt-1 text-3xl">{{ __('data.title') }}</h1>
    <p class="mt-4">{{ __('data.intro') }}</p>
    <p class="mt-2 text-sm text-ink/75">{{ __('data.worker_hint') }}</p>

    @php($exportBusy = in_array($export['state'] ?? null, ['queued', 'running'], true))
    <section
        class="rivets seam mt-6 rounded-md border-2 bg-surface p-6"
        data-export
        @if ($exportBusy) wire:poll.2s @endif
    >
        <h2 class="label-plate text-xl">{{ __('data.export.title') }}</h2>

        @if ($exportBusy)
            <div class="mt-4" role="status">
                <p>{{ $export['state'] === 'queued' ? __('data.export.queued') : __('data.export.running') }}</p>
                <div
                    class="tape-measure mt-2"
                    role="progressbar"
                    aria-label="{{ __('data.progress_label') }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $export['percent'] }}"
                >
                    <div class="tape-measure-fill" style="width: {{ $export['percent'] }}%"></div>
                </div>
                <p class="mt-1 font-mono text-sm">{{ $export['percent'] }} %</p>
            </div>
        @else
            @if ($exportFile)
                <div class="mt-4 rounded-md border-l-4 border-patina bg-bg px-4 py-3" role="status" data-export-ready>
                    <p>{{ __('data.export.ready') }}</p>
                    <a href="{{ route('settings.data.download', $exportFile['name']) }}" class="font-semibold text-patina underline-offset-4 hover:underline">
                        {{ __('data.export.download') }}
                    </a>
                    <span class="font-mono text-sm">({{ $exportFile['name'] }})</span>
                    <p class="mt-1 text-sm text-ink/75">
                        {{ __('data.export.until', ['size' => \Illuminate\Support\Number::fileSize($exportFile['size'], 1), 'time' => $exportFile['until']->isoFormat('LLL')]) }}
                    </p>
                </div>
            @elseif (($export['state'] ?? null) === 'failed')
                <p class="mt-4 text-oxblood" role="alert">{{ __('data.export.errors.'.$export['reason']) }}</p>
            @endif

            <button
                type="button"
                wire:click="export"
                wire:loading.attr="disabled"
                class="mt-4 rounded-md bg-brass px-4 py-1.5 font-semibold text-on-brass hover:opacity-90"
            >{{ __('data.export.button') }}</button>
        @endif
    </section>

    <section class="rivets seam mt-6 rounded-md border-2 bg-surface p-6" data-import>
        <h2 class="label-plate text-xl">{{ __('data.import.title') }}</h2>

        @if (in_array($import['state'] ?? null, ['queued', 'running'], true))
            {{-- The import replaces the database and the session with it, so this polls a
                 plain status URL and reloads the whole page when it is over. --}}
            <div
                class="mt-4"
                role="status"
                x-data="{
                    state: @js($import['state']),
                    percent: @js($import['percent']),
                    async poll() {
                        try {
                            let response = await fetch(@js(route('settings.data.import-status')), { headers: { Accept: 'application/json' } })
                            if (! response.ok || response.redirected) return window.location.reload()
                            let status = await response.json()
                            this.state = status.state
                            this.percent = status.percent
                            if (status.state !== 'queued' && status.state !== 'running') return window.location.reload()
                        } catch {}
                        setTimeout(() => this.poll(), 2000)
                    },
                }"
                x-init="setTimeout(() => poll(), 2000)"
                data-import-running
            >
                <p x-show="state === 'queued'">{{ __('data.import.queued') }}</p>
                <p x-show="state !== 'queued'" x-cloak>{{ __('data.import.running') }}</p>
                <div
                    class="tape-measure mt-2"
                    role="progressbar"
                    aria-label="{{ __('data.progress_label') }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    x-bind:aria-valuenow="percent"
                >
                    <div class="tape-measure-fill" x-bind:style="{ width: percent + '%' }"></div>
                </div>
                <p class="mt-1 font-mono text-sm" x-text="percent + ' %'"></p>
            </div>
        @else
            @if (($import['state'] ?? null) === 'done')
                <p class="mt-4 rounded-md border-l-4 border-patina bg-bg px-4 py-3" role="status">
                    {{ __('data.import.done', ['count' => $import['patterns'] ?? 0]) }}
                </p>
            @elseif (($import['state'] ?? null) === 'failed')
                <p class="mt-4 text-oxblood" role="alert" data-import-error>
                    {{ __('data.import.errors.'.$import['reason'], $import['replace'] ?? []) }}
                    {{ __('data.import.unchanged') }}
                </p>
            @endif

            @if (! $empty)
                <p class="mt-4" data-import-unavailable>{{ __('data.import.not_empty') }}</p>
            @else
                <p class="mt-2">{{ __('data.import.intro') }}</p>

                @if ($archive && ! $errors->has('archive'))
                    <div
                        role="alertdialog"
                        aria-labelledby="import-question"
                        aria-describedby="import-warning"
                        class="mt-4 rounded-md border-2 border-oxblood bg-bg p-4"
                        data-import-question
                    >
                        <p id="import-question" class="font-semibold">{{ __('data.import.question', ['name' => $archive->getClientOriginalName()]) }}</p>
                        <p id="import-warning" class="mt-2">{{ __('data.import.warning') }}</p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            <button
                                type="button"
                                wire:click="import"
                                wire:loading.attr="disabled"
                                class="rounded-md bg-oxblood px-4 py-1.5 font-semibold text-surface hover:opacity-90"
                            >{{ __('data.import.confirm') }}</button>
                            <button type="button" wire:click="cancelImport" class="text-patina underline-offset-4 hover:underline">
                                {{ __('data.import.cancel') }}
                            </button>
                        </div>
                    </div>
                @else
                    <x-drop-zone
                        class="mt-4"
                        model="archive"
                        purpose="collection"
                        accept=".zip,application/zip"
                        :multiple="false"
                        :label="__('data.import.drop')"
                        :button="__('data.import.browse')"
                        :hint="__('data.import.hint', ['max' => \Illuminate\Support\Number::fileSize((int) config('patterns.max_collection_kb') * 1024)])"
                    />
                    @error('archive')
                        <p class="mt-2 text-oxblood" role="alert">{{ $message }}</p>
                    @enderror
                @endif
            @endif
        @endif
    </section>
</div>
