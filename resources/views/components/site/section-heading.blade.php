@props([
    'title',
    'eyebrow' => null,
    'description' => null,
    'align' => 'left',
    'as' => 'h2',
])

<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $align === 'center']) }}>
    @if ($eyebrow)
        <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">{{ $eyebrow }}</p>
    @endif
    <{{ $as }} class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $title }}</{{ $as }}>
    @if ($description)
        <p class="mt-4 text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">{{ $description }}</p>
    @endif
</div>
