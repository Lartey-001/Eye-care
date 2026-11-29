@props([
    'type' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $icon = match ($type) {
        'success' => 'check-circle',
        'warning', 'error' => 'exclamation-triangle',
        default => 'information-circle',
    };
@endphp

<div
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    @if ($dismissible) data-module="dismissible" @endif
    {{ $attributes->class([
        'flex gap-3 rounded-xl px-4 py-3 text-sm ring-1 ring-inset',
        'bg-emerald-50 text-emerald-900 ring-emerald-200' => $type === 'success',
        'bg-accent-50 text-accent-700 ring-accent-100' => $type === 'warning',
        'bg-red-50 text-red-900 ring-red-200' => $type === 'error',
        'bg-sky-50 text-sky-900 ring-sky-200' => $type === 'info',
    ]) }}
>
    <x-ui.icon :name="$icon" class="mt-0.5 size-5" />
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['mt-0.5' => $title])>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" data-dismiss hidden class="-m-1 h-fit rounded-md p-1 opacity-70 hover:opacity-100">
            <span class="sr-only">{{ __('Dismiss') }}</span>
            <x-ui.icon name="x-mark" class="size-4" />
        </button>
    @endif
</div>
