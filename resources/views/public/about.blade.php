{{--
    About us. Every statement on this page comes from config('eyecare.company') and config('eyecare.about'),
    so management can revise the wording there without editing this page.
--}}
@php
    $company = config('eyecare.company');
    $about = config('eyecare.about');
@endphp

<x-layouts.public title="About us" :description="'About '.$company['name'].': our vision, mission, core values, objectives and motto.'">
    <x-site.page-hero
        :eyebrow="'About '.$company['short_name']"
        :title="$company['name']"
        :description="$company['positioning']"
    />

    {{-- Introduction --}}
    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto grid max-w-7xl items-center gap-12 lg:grid-cols-2 lg:gap-16">
            <div>
                <x-site.section-heading eyebrow="Who we are" title="Eye care that reaches people where they are" />
                <div class="mt-6 space-y-4 text-base leading-7 text-slate-600">
                    @foreach ($about['introduction'] as $paragraph)
                        <p>{{ str_replace(':company', $company['name'], $paragraph) }}</p>
                    @endforeach
                </div>
            </div>
            <x-site.photo name="about" alt="Our team at a screening activity" />
        </div>
    </section>

    {{-- Motto --}}
    <section aria-labelledby="motto-heading" class="px-4 sm:px-6 lg:px-8">
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-ink-950 px-6 py-12 text-center sm:px-12 sm:py-16">
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-16 size-72 rounded-full border-[44px] border-brand-500/15"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -top-20 -right-16 size-64 rounded-full border-[36px] border-aqua-400/15"></div>
            <h2 id="motto-heading" class="relative font-sans text-sm font-semibold tracking-wide text-aqua-300 uppercase">Our motto</h2>
            <p class="relative mx-auto mt-4 max-w-3xl font-display text-3xl font-bold tracking-tight break-words text-white sm:text-4xl lg:text-5xl">
                <span aria-hidden="true" class="text-aqua-400">“</span>{{ $company['motto'] }}<span aria-hidden="true" class="text-aqua-400">”</span>
            </p>
        </div>
    </section>

    {{-- Vision and mission --}}
    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-6 lg:grid-cols-2">
            <article class="relative overflow-hidden rounded-3xl bg-brand-700 p-8 sm:p-10">
                <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full border-[32px] border-white/10"></div>
                <span class="relative flex size-12 items-center justify-center rounded-xl bg-white/10 text-aqua-300 ring-1 ring-white/20"><x-ui.icon name="eye" /></span>
                <h2 class="relative mt-6 font-sans text-sm font-semibold tracking-wide text-aqua-100 uppercase">Our vision</h2>
                <p class="relative mt-3 text-xl leading-8 font-medium text-white sm:text-2xl sm:leading-9">{{ $about['vision'] }}</p>
            </article>
            <article class="rounded-3xl bg-white p-8 shadow-card ring-1 ring-slate-200/80 sm:p-10">
                <span class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-ui.icon name="clipboard-check" /></span>
                <h2 class="mt-6 font-sans text-sm font-semibold tracking-wide text-brand-700 uppercase">Our mission</h2>
                <p class="mt-3 text-lg leading-8 text-ink-900">{{ $about['mission'] }}</p>
            </article>
        </div>
    </section>

    {{-- Core values --}}
    <section class="bg-white px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <x-site.section-heading align="center" eyebrow="Core values" title="The principles behind our work" description="How we deliver our services, how our team works, and how we relate to clients and communities." />
            <ul role="list" class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($about['values'] as $value)
                    <li class="rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-200/80">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-white text-brand-700 shadow-card ring-1 ring-brand-100"><x-ui.icon :name="$value['icon']" /></span>
                        <h3 class="mt-5 text-lg font-bold">{{ $value['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $value['text'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Objectives --}}
    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-10 lg:grid-cols-5 lg:gap-16">
            <div class="lg:col-span-2">
                <x-site.section-heading eyebrow="Objectives" title="What we are working towards" description="The goals that guide where we go, what we do at each activity and how we measure our work." class="lg:sticky lg:top-28" />
            </div>
            <ol role="list" class="grid gap-4 sm:grid-cols-2 lg:col-span-3">
                @foreach ($about['objectives'] as $objective)
                    <li class="flex gap-4 rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80">
                        <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink-950 font-display text-base font-bold text-aqua-400">{{ $loop->iteration }}</span>
                        <p class="min-w-0 self-center text-sm leading-6 font-medium text-ink-900">{{ $objective }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <x-site.cta-band />
</x-layouts.public>
