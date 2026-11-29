<x-layouts.public title="Services" description="Eye-screening and eye-health awareness services for individuals, schools, workplaces, churches, NGOs and communities.">
    <x-site.page-hero
        eyebrow="Services"
        title="Our screening and eye-health services"
        description="Choose the service that suits your group. If you are not sure, send a request and we will advise you."
    >
        <x-site.request-button size="lg" />
    </x-site.page-hero>

    <section class="px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-7xl">
            @if ($services->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        icon="clipboard-check"
                        title="Tell us what your group needs"
                        description="We plan vision screening and eye-health awareness activities for schools, workplaces, organisations and communities. Send a request or contact us and we will advise you on the right programme."
                    >
                        <div class="flex flex-wrap justify-center gap-3">
                            <x-site.request-button />
                            <x-ui.button :href="route('contact')" variant="secondary">Contact us</x-ui.button>
                        </div>
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($services as $service)
                        @include('public.partials.service-card', ['service' => $service, 'headingLevel' => 2])
                    @endforeach
                </div>
            @endif

            <x-ui.alert type="info" class="mt-10">
                Our screenings identify people who may need further care. They are not a diagnosis, and we do not provide prescriptions or treatment. Where needed, we refer people for a full examination.
            </x-ui.alert>
        </div>
    </section>

    <x-site.cta-band />
</x-layouts.public>
