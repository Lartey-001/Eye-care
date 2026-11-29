@props([
    'title' => 'Plan an eye screening with us',
    'description' => 'Tell us who the screening is for, where and when. We will review your request, check availability and confirm the arrangements with you.',
])

<section {{ $attributes->class(['px-4 py-16 sm:px-6 sm:py-20 lg:px-8']) }}>
    <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-ink-950 px-6 py-14 shadow-raised sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-10 lg:px-16">
        <div aria-hidden="true" class="pointer-events-none absolute -top-28 -right-20 size-96 rounded-full border-[56px] border-brand-500/15"></div>
        <div class="relative max-w-2xl">
            <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">{{ $title }}</h2>
            <p class="mt-4 text-base leading-7 text-ink-200 sm:text-lg">{{ $description }}</p>
        </div>
        <div class="relative mt-8 flex flex-wrap gap-3 lg:mt-0 lg:shrink-0">
            <x-site.request-button size="lg" />
            <x-ui.button :href="route('how-it-works')" variant="ghost" size="lg" class="text-white hover:bg-white/10 hover:text-white">How it works</x-ui.button>
        </div>
    </div>
</section>
