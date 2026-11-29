@php
    $details = [
        'individual' => ['icon' => 'user', 'text' => 'Request a screening for yourself or your family. You only need to give your contact details, preferred date and location.'],
        'school' => ['icon' => 'academic-cap', 'text' => 'Screening for pupils and staff on school premises, planned around the timetable. Early detection helps children learn comfortably.'],
        'company' => ['icon' => 'building-office', 'text' => 'Workplace screening and eye-health sessions for employees, including those who spend long hours at screens or driving.'],
        'organisation' => ['icon' => 'building-library', 'text' => 'Associations, institutions and other organisations that want to offer screening to their members or staff.'],
        'church' => ['icon' => 'heart', 'text' => 'Screening activities for congregations, often held after services or during church events.'],
        'ngo' => ['icon' => 'globe', 'text' => 'Partnerships with NGOs delivering eye-health programmes to the people they support.'],
        'community' => ['icon' => 'user-group', 'text' => 'Community outreach and screening events in towns, neighbourhoods and rural areas.'],
        'other' => ['icon' => 'sparkles', 'text' => 'Another kind of group? Tell us about it in your request and we will see how we can help.'],
    ];
@endphp

<x-layouts.public title="Who we serve" description="Eye screening for individuals, schools, companies, churches, NGOs, communities and other organisations.">
    <x-site.page-hero
        eyebrow="Who we serve"
        title="Eye care for individuals and groups of every size"
        description="Whether it is one person or an entire school, the request process is the same: tell us what you need and we will plan it with you."
    />

    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <ul role="list" class="mx-auto grid max-w-7xl gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($requestTypes as $type)
                @php($detail = $details[$type->value])
                <li class="flex flex-col rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-200/80">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                        <x-ui.icon :name="$detail['icon']" />
                    </span>
                    <h2 class="mt-5 text-lg font-semibold">{{ match ($type) { \App\Enums\RequestType::Other => 'Other groups', \App\Enums\RequestType::Ngo => 'NGOs', default => \Illuminate\Support\Str::plural($type->label()) } }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $detail['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="bg-slate-50 px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto grid max-w-7xl items-center gap-12 lg:grid-cols-2">
            <x-site.photo name="who-we-serve" alt="Group eye-screening session" />
            <div>
                <x-site.section-heading
                    eyebrow="Group requests"
                    title="What we need from organisations"
                    description="For group requests we ask for a few extra details so we can plan the right team and equipment."
                />
                <ul role="list" class="mt-8 space-y-4">
                    @foreach ([
                        'The name and type of your organisation',
                        'A contact person, with email and phone number',
                        'The location or venue for the screening',
                        'An estimate of how many people will take part',
                        'Your preferred date and, if possible, an alternative date',
                    ] as $item)
                        <li class="flex gap-3 text-slate-700">
                            <x-ui.icon name="check-circle" class="mt-0.5 text-brand-600" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <x-site.cta-band />
</x-layouts.public>
