@props(['pattern'])

{{-- Release 2: the fact sheet (Steckbrief) on the detail page. Only filled fields of the
     pattern's own library; nothing at all when they are all empty. --}}
@php($rows = $pattern->factSheet())
@if ($rows !== [])
    <section class="mt-5" data-fact-sheet aria-labelledby="fact-sheet-heading">
        <h2 id="fact-sheet-heading" class="sr-only">{{ __('fact_sheet.title') }}</h2>
        <dl class="grid grid-cols-[max-content_minmax(0,1fr)] gap-x-4 gap-y-1.5">
            @foreach ($rows as $row)
                <dt class="text-ink/75">{{ $row['field']->label($pattern->craft) }}</dt>
                <dd @class(['whitespace-pre-line', 'font-mono' => $row['field']->isMeasurement()])>{{ $row['value'] }}</dd>
            @endforeach
        </dl>
    </section>
@endif
