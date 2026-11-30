@props([
    'name',
    'alt',
    'aspect' => 'aspect-[4/3]',
    'eager' => false,
    'src' => null,
    'position' => 'object-center',
])

{{--
    Website photograph slot. Shows $src (a path under public/) when given and present; otherwise
    public/images/site/{name}.webp|.jpg|.png when that file exists; otherwise a branded illustration.
    $position sets the focal point when the photo is cropped to the slot's aspect ratio (object-position).
--}}
@php
    $file = $src && file_exists(public_path($src))
        ? $src
        : collect(['webp', 'jpg', 'jpeg', 'png'])
            ->map(fn (string $extension) => "images/site/{$name}.{$extension}")
            ->first(fn (string $path) => file_exists(public_path($path)));
@endphp

<div {{ $attributes->class(['relative overflow-hidden rounded-3xl bg-brand-100 shadow-raised ring-1 ring-black/5', $aspect]) }}>
    @if ($file)
        <img
            src="{{ asset($file) }}"
            alt="{{ $alt }}"
            @class(['absolute inset-0 size-full object-cover', $position])
            @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif
        >
    @else
        <div role="img" aria-label="{{ $alt }}" class="absolute inset-0 bg-gradient-to-br from-brand-600 via-brand-700 to-ink-900">
            <svg aria-hidden="true" class="absolute inset-0 size-full" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" fill="none">
                <circle cx="300" cy="80" r="150" stroke="white" stroke-opacity=".08" stroke-width="36" />
                <circle cx="300" cy="80" r="80" stroke="white" stroke-opacity=".1" stroke-width="20" />
                <circle cx="300" cy="80" r="26" fill="white" fill-opacity=".12" />
                <circle cx="60" cy="280" r="110" stroke="white" stroke-opacity=".06" stroke-width="28" />
            </svg>
            <div class="absolute inset-x-6 bottom-6 flex items-center gap-3 text-white/90">
                <span class="flex size-10 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20 backdrop-blur-sm">
                    <x-ui.icon name="eye" class="size-5" />
                </span>
                <span class="text-sm font-medium">{{ $alt }}</span>
            </div>
        </div>
    @endif
</div>
