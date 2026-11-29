@props([
    'href' => null,
    'tone' => 'dark',
])

{{--
    Company logo. Uses the image in config('eyecare.company.logo') (or logo_light on dark backgrounds) when one
    is set; otherwise a temporary text-based identity built from the company name. The mark is a placeholder,
    not an approved logo.
--}}
@php
    $company = config('eyecare.company');
    $image = $tone === 'light' ? ($company['logo_light'] ?? null) : ($company['logo'] ?? null);
    $shortName = $company['short_name'] ?: $company['name'];
    $rest = \Illuminate\Support\Str::startsWith($company['name'], $shortName) ? trim(\Illuminate\Support\Str::after($company['name'], $shortName)) : '';
@endphp

<a href="{{ $href ?? url('/') }}" {{ $attributes->class(['inline-flex items-center gap-2.5 rounded-lg focus-visible:outline-offset-4']) }}>
    @if ($image)
        <img src="{{ asset($image) }}" alt="{{ $company['name'] }}" class="h-9 w-auto">
    @else
        <span @class([
            'flex size-9 shrink-0 items-center justify-center rounded-xl shadow-card',
            'bg-ink-950 text-aqua-400' => $tone === 'dark',
            'bg-white/10 text-aqua-400 ring-1 ring-white/15' => $tone === 'light',
        ])>
            <x-ui.icon name="eye" class="size-5" />
        </span>
        <span class="flex flex-col leading-none">
            <span @class([
                'font-display text-lg font-bold tracking-tight whitespace-nowrap',
                'text-ink-950' => $tone === 'dark',
                'text-white' => $tone === 'light',
            ])>{{ $shortName }}</span>
            @if ($rest !== '')
                <span @class([
                    'mt-1 text-[0.625rem] font-semibold tracking-[0.14em] whitespace-nowrap uppercase',
                    'text-brand-700' => $tone === 'dark',
                    'text-aqua-300' => $tone === 'light',
                ])>{{ $rest }}</span>
            @endif
        </span>
    @endif
</a>
