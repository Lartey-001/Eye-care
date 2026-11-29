@props([
    'tone' => 'neutral',
])

<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset whitespace-nowrap',
    'bg-slate-100 text-slate-700 ring-slate-200' => $tone === 'neutral',
    'bg-brand-50 text-brand-800 ring-brand-200' => $tone === 'brand',
    'bg-emerald-50 text-emerald-800 ring-emerald-200' => $tone === 'success',
    'bg-accent-50 text-accent-700 ring-accent-100' => $tone === 'warning',
    'bg-red-50 text-red-800 ring-red-200' => $tone === 'danger',
    'bg-sky-50 text-sky-800 ring-sky-200' => $tone === 'info',
]) }}>{{ $slot }}</span>
