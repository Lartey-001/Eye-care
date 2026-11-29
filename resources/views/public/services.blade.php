{{--
    Service catalogue in two sections:
    - Core Screening Services: bookable services from the database (Admin → Services), each linking to the booking form.
    - Data and Reporting Services: the client's reporting offerings from config('eyecare.data_services'); information only.
--}}
@php($dataServices = config('eyecare.data_services', []))

<x-layouts.public title="Services" description="School-based vision screening and the reporting that supports it: visual acuity, colour vision, binocular vision, refraction and eye health checks, with referrals and analytics.">
    <x-site.page-hero
        eyebrow="Services"
        title="School vision screening and reporting"
        description="We help schools check every student's vision early and accurately, identify children who need eye care, and follow up with clear referrals and reporting."
    >
        <x-site.request-button size="lg" />
    </x-site.page-hero>

    {{-- Core Screening Services --}}
    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-7xl">
            <x-site.section-heading
                eyebrow="Core Screening Services"
                title="Screening and assessment"
                description="Each screening programme is planned with the school around its timetable and the number of students."
            />

            @if ($services->isEmpty())
                <x-ui.card class="mt-10">
                    <x-ui.empty-state
                        icon="clipboard-check"
                        title="Tell us what your school needs"
                        description="We plan vision screening programmes for schools and organisations. Send a request or contact us and we will advise you on the right programme."
                    >
                        <div class="flex flex-wrap justify-center gap-3">
                            <x-site.request-button />
                            <x-ui.button :href="route('contact')" variant="secondary">Contact us</x-ui.button>
                        </div>
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <div class="mt-10 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($services as $service)
                        @include('public.partials.service-card', ['service' => $service, 'headingLevel' => 3])
                    @endforeach
                </div>
            @endif

            <x-ui.alert type="info" class="mt-10">
                Screening results are not a diagnosis. Where findings suggest further care may be needed, we provide a referral so that the student can be examined by an eye-care professional.
            </x-ui.alert>
        </div>
    </section>

    {{-- Data and Reporting Services --}}
    @if ($dataServices)
        <section class="bg-slate-50 px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <x-site.section-heading
                    eyebrow="Data and Reporting Services"
                    title="Results, referrals and insights"
                    description="Reporting that helps schools and programme organisers act on screening findings and plan with confidence."
                />

                <div class="mt-10 grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($dataServices as $item)
                        <article class="flex h-full flex-col rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-200/80">
                            <span class="flex size-12 items-center justify-center rounded-xl bg-ink-950 text-aqua-400" aria-hidden="true">
                                <x-ui.icon :name="$item['icon']" class="size-6" />
                            </span>
                            <h3 class="mt-5 text-lg font-semibold text-ink-950">{{ $item['title'] }}</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $item['text'] }}</p>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10 flex flex-col items-start gap-4 rounded-2xl bg-white p-6 ring-1 ring-slate-200/80 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm leading-6 text-slate-700">Reporting arrangements are agreed with each school or organisation as part of its screening programme.</p>
                    <x-ui.button :href="route('contact', ['subject' => \App\Enums\ContactSubject::Partnership->value])" variant="secondary" icon="envelope" class="shrink-0">Discuss reporting for your school</x-ui.button>
                </div>
            </div>
        </section>
    @endif

    <x-site.cta-band />
</x-layouts.public>
