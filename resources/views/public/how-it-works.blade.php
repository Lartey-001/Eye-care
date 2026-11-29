<x-layouts.public title="How it works" description="How to request an eye screening: send a request, we review it, confirm the arrangements with you, and carry out the screening.">
    <x-site.page-hero
        eyebrow="How it works"
        title="A clear process from request to screening day"
        description="Requesting a screening takes a few minutes. Our team then reviews your request and agrees every detail with you before the activity is confirmed."
    >
        <x-site.request-button size="lg" />
    </x-site.page-hero>

    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-7xl">
            @include('public.partials.process-steps')

            <x-ui.alert type="info" title="A request is not an automatic booking" class="mt-10">
                When you submit a request, we review it and check availability. We then confirm it or propose a suitable alternative.
                Your screening is only booked once we have confirmed it with you.
            </x-ui.alert>
        </div>
    </section>

    <section class="bg-slate-50 px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto grid max-w-7xl gap-12 lg:grid-cols-3">
            <x-site.section-heading
                eyebrow="Staying informed"
                title="You will always know where your request stands"
                description="Every request has a booking reference. We email you whenever its status changes."
            />

            <dl class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                @foreach ([
                    ['label' => 'Pending review', 'tone' => 'info', 'text' => 'We have received your request and will review it shortly.'],
                    ['label' => 'Awaiting your response', 'tone' => 'warning', 'text' => 'We have proposed another date or arrangement. Please accept or decline it.'],
                    ['label' => 'Confirmed', 'tone' => 'brand', 'text' => 'Your request is accepted and the date is agreed.'],
                    ['label' => 'Scheduled', 'tone' => 'brand', 'text' => 'Time, venue and our team are finalised. You will get a reminder before the day.'],
                    ['label' => 'Completed', 'tone' => 'success', 'text' => 'The screening has taken place. We will invite you to share feedback.'],
                    ['label' => 'Postponed, declined or cancelled', 'tone' => 'neutral', 'text' => 'If plans change, we tell you why and what happens next.'],
                ] as $status)
                    <div class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80">
                        <dt><x-ui.badge :tone="$status['tone']">{{ $status['label'] }}</x-ui.badge></dt>
                        <dd class="mt-3 text-sm leading-6 text-slate-600">{{ $status['text'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-3xl">
            <x-site.section-heading align="center" eyebrow="Questions" title="Frequently asked questions" />
            <div class="mt-10 divide-y divide-slate-200 rounded-2xl bg-white shadow-card ring-1 ring-slate-200/80">
                @foreach ([
                    ['q' => 'Do I need an account to request a screening?', 'a' => 'No. You can send a request without signing in. Creating an account lets you follow your requests and respond to proposed dates in one place.'],
                    ['q' => 'How will I know my request was received?', 'a' => 'You receive a booking reference straight away and an email confirming that we have your request.'],
                    ['q' => 'What if my preferred date is not available?', 'a' => 'We propose an alternative date or arrangement, and you can accept or decline it.'],
                    ['q' => 'Do you give a diagnosis or prescriptions?', 'a' => 'No. Screening identifies people who may need further care, and we refer them where needed. It is not a full eye examination.'],
                ] as $faq)
                    <details class="group px-6 py-5 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium text-ink-950">
                            {{ $faq['q'] }}
                            <x-ui.icon name="chevron-down" class="size-5 text-slate-400 transition group-open:rotate-180" />
                        </summary>
                        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <x-site.cta-band />
</x-layouts.public>
