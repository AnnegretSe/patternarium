@props(['status'])
{{-- Small status mark on a tile (release 2, ticket 04); nothing without a status. --}}
@if ($status)
    @php($label = __('status.mark', ['status' => $status->label()]))
    <span
        data-status-mark="{{ $status->value }}"
        title="{{ $label }}"
        {{ $attributes->class('rounded-full bg-surface p-1.5 text-patina shadow-sm') }}
    >
        <x-status-icon :status="$status" class="size-5" />
        <span class="sr-only">{{ $label }}</span>
    </span>
@endif
