@props([
    'label',
    'value',
    'icon' => null,
    'hint' => null,
    'href' => null,
])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class([
    'group flex items-start gap-4 rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80',
    'transition hover:ring-brand-300 hover:shadow-raised' => $href,
]) }}>
    @if ($icon)
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
            <x-ui.icon :name="$icon" class="size-5" />
        </span>
    @endif
    <div class="min-w-0">
        <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
        <p class="mt-1 text-2xl font-semibold tracking-tight text-ink-950 tabular-nums">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
        @endif
    </div>
</{{ $tag }}>
