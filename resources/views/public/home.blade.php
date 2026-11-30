@php
    $company = config('eyecare.company');
    // The motto's second phrase is highlighted when it has two ("Clearer Vision, Healthier Lives.").
    $mottoLead = \Illuminate\Support\Str::contains($company['motto'], ', ') ? \Illuminate\Support\Str::before($company['motto'], ', ').',' : $company['motto'];
    $mottoRest = \Illuminate\Support\Str::contains($company['motto'], ', ') ? \Illuminate\Support\Str::after($company['motto'], ', ') : null;
@endphp

<x-layouts.public :description="$company['name'].': school vision screening, referrals and reporting, so every student can see clearly and learn fully. Request a screening online and we will confirm the details with you.'">
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-brand-50 via-white to-white">
        <div aria-hidden="true" class="pointer-events-none absolute -top-40 -left-32 size-[30rem] rounded-full bg-brand-100/50 blur-3xl"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 pt-14 pb-16 sm:px-6 sm:pt-20 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:pt-24 lg:pb-24">
            <div>
                <x-ui.badge tone="brand" class="px-3 py-1 text-sm">
                    <x-ui.icon name="eye" class="size-4" />
                    {{ $company['name'] }}
                </x-ui.badge>
                <h1 class="mt-6 text-4xl leading-tight font-bold tracking-tight sm:text-5xl lg:text-6xl lg:leading-[1.05]">
                    {{ $mottoLead }}@if ($mottoRest) <span class="text-brand-700">{{ $mottoRest }}</span>@endif
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">
                    {{ $company['name'] }} helps schools check every student's vision early and accurately, so children who need eye care are identified and connected with timely support. We also work with organisations and community groups.
                    Request a screening online, and our team will review it and agree the details with you.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-site.request-button size="lg" />
                    <x-ui.button :href="route('how-it-works')" variant="secondary" size="lg" icon="arrow-right">How it works</x-ui.button>
                </div>

                <dl class="mt-10 grid max-w-xl grid-cols-1 gap-4 sm:grid-cols-3">
                    @foreach ([
                        ['icon' => 'clipboard-check', 'title' => 'Simple request', 'text' => 'A short guided form'],
                        ['icon' => 'map-pin', 'title' => 'At your location', 'text' => 'Schools, offices, venues'],
                        ['icon' => 'envelope', 'title' => 'Kept informed', 'text' => 'Updates at every step'],
                    ] as $point)
                        <div class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-brand-700 shadow-card ring-1 ring-slate-200">
                                <x-ui.icon :name="$point['icon']" class="size-5" />
                            </span>
                            <div>
                                <dt class="text-sm font-semibold text-ink-950">{{ $point['title'] }}</dt>
                                <dd class="text-sm text-slate-600">{{ $point['text'] }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="relative">
                <x-site.photo name="home-hero" src="images/landing/hero.jpeg" position="object-[60%_center]" alt="A screener checking a student's eyes during a vision screening" aspect="aspect-[4/3] lg:aspect-[5/4]" eager />
                <div class="absolute -bottom-6 left-4 hidden max-w-xs rounded-2xl bg-white p-4 shadow-raised ring-1 ring-slate-200 sm:block lg:-left-8">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                            <x-ui.icon name="check-circle" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-ink-950">Every request is reviewed</p>
                            <p class="mt-0.5 text-xs leading-5 text-slate-600">We confirm the date or suggest an alternative before anything is booked.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Services --}}
    <section class="px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <x-site.section-heading
                    eyebrow="Core screening services"
                    title="Vision screening for schools"
                    description="From visual acuity to eye health checks, each programme is planned around the school's timetable and number of students, with referrals and reporting to follow."
                />
                <x-ui.button :href="route('services')" variant="secondary" icon="arrow-right" class="self-start sm:self-auto">All services</x-ui.button>
            </div>

            @if ($services->isEmpty())
                <x-ui.card class="mt-10">
                    <x-ui.empty-state icon="clipboard-check" title="Tell us what your group needs" description="We plan vision screening and eye-health awareness activities for schools, workplaces, organisations and communities. Send a request and we will advise you on the right programme.">
                        <x-site.request-button variant="secondary" />
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        @include('public.partials.service-card', ['service' => $service, 'compact' => true])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Who we serve --}}
    <section class="bg-slate-50 px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-12 lg:grid-cols-5 lg:gap-16">
            <div class="lg:col-span-2">
                <x-site.section-heading
                    eyebrow="Who we serve"
                    title="For individuals and every kind of group"
                    description="We work with people on their own and with organisations that want to look after the eyesight of their students, staff, members or community."
                />
                <x-ui.button :href="route('who-we-serve')" variant="secondary" icon="arrow-right" class="mt-8">Who we serve</x-ui.button>
            </div>
            <ul role="list" class="grid gap-4 sm:grid-cols-2 lg:col-span-3">
                @foreach ([
                    ['icon' => 'user', 'title' => 'Individuals', 'text' => 'Personal screening requests.'],
                    ['icon' => 'academic-cap', 'title' => 'Schools', 'text' => 'Screening for pupils and staff.'],
                    ['icon' => 'building-office', 'title' => 'Companies', 'text' => 'Workplace eye-health activities.'],
                    ['icon' => 'building-library', 'title' => 'Churches', 'text' => 'Screening for congregations.'],
                    ['icon' => 'globe', 'title' => 'NGOs', 'text' => 'Partnership programmes.'],
                    ['icon' => 'user-group', 'title' => 'Communities', 'text' => 'Outreach and community events.'],
                ] as $group)
                    <li class="flex items-start gap-4 rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                            <x-ui.icon :name="$group['icon']" />
                        </span>
                        <div>
                            <h3 class="font-semibold">{{ $group['title'] }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $group['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- How it works --}}
    <section class="px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <x-site.section-heading
                align="center"
                eyebrow="How it works"
                title="From request to screening in four steps"
                description="A request is not an automatic booking. We check every request and confirm the arrangements with you first."
            />
            @include('public.partials.process-steps', ['class' => 'mt-12'])
        </div>
    </section>

    {{-- Impact: only shown once real aggregate figures exist --}}
    @if ($impact)
        <section class="bg-brand-700 px-4 py-14 text-white sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <h2 class="text-center text-sm font-semibold tracking-wide text-brand-100 uppercase">Our work so far</h2>
                <dl class="mt-8 grid gap-8 text-center sm:grid-cols-3">
                    <div>
                        <dt class="text-sm text-brand-100">Screening activities completed</dt>
                        <dd class="mt-2 text-4xl font-semibold tracking-tight text-white tabular-nums">{{ number_format($impact['activities']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-brand-100">People screened</dt>
                        <dd class="mt-2 text-4xl font-semibold tracking-tight text-white tabular-nums">{{ number_format($impact['screened']) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-brand-100">Referred for further care</dt>
                        <dd class="mt-2 text-4xl font-semibold tracking-tight text-white tabular-nums">{{ number_format($impact['referrals']) }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    @endif

    {{-- Gallery preview: only published photographs --}}
    @if ($galleryPreview->isNotEmpty())
        <section class="bg-slate-50 px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <x-site.section-heading eyebrow="Gallery" title="Moments from our screening activities" />
                    <x-ui.button :href="route('gallery')" variant="secondary" icon="arrow-right" class="self-start sm:self-auto">View gallery</x-ui.button>
                </div>
                <x-site.gallery-grid :entries="$galleryPreview" class="mt-10" />
            </div>
        </section>
    @endif

    <x-site.cta-band />
</x-layouts.public>
