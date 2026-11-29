@props([
    'title',
    'eyebrow' => null,
    'description' => null,
])

<section class="relative overflow-hidden border-b border-slate-200/70 bg-gradient-to-b from-brand-50 via-brand-50/40 to-white">
    <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 size-80 rounded-full border-[40px] border-brand-100/60"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -top-6 -right-6 size-36 rounded-full border-[18px] border-brand-200/40"></div>

    <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="max-w-3xl">
            @if ($eyebrow)
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">{{ $eyebrow }}</p>
            @endif
            <h1 class="mt-2 text-4xl font-semibold tracking-tight sm:text-5xl">{{ $title }}</h1>
            @if ($description)
                <p class="mt-5 text-lg leading-8 text-slate-600">{{ $description }}</p>
            @endif
            @if (! $slot->isEmpty())
                <div class="mt-8 flex flex-wrap gap-3">{{ $slot }}</div>
            @endif
        </div>
    </div>
</section>
