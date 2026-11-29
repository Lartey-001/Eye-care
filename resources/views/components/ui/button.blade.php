@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'block' => false,
])

@php
    $classes = \Illuminate\Support\Arr::toCssClasses([
        'inline-flex items-center justify-center gap-2 rounded-lg font-semibold whitespace-nowrap transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-60',
        'w-full' => $block,
        'px-3 py-1.5 text-sm' => $size === 'sm',
        'px-4 py-2.5 text-sm' => $size === 'md',
        'px-5 py-3 text-base' => $size === 'lg',
        'bg-brand-700 text-white shadow-card hover:bg-brand-800 focus-visible:outline-brand-700' => $variant === 'primary',
        'bg-white text-ink-900 ring-1 ring-inset ring-slate-300 shadow-card hover:bg-slate-50 focus-visible:outline-brand-700' => $variant === 'secondary',
        'text-ink-700 hover:bg-slate-100 hover:text-ink-950 focus-visible:outline-brand-700' => $variant === 'ghost',
        'bg-red-700 text-white shadow-card hover:bg-red-800 focus-visible:outline-red-700' => $variant === 'danger',
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>
        @if ($icon)<x-ui.icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </button>
@endif
