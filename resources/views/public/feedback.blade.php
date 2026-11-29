<x-layouts.public title="Your feedback" :indexable="false">
    <section class="px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-2xl">
            <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Request {{ $booking->reference }}</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">How did it go?</h1>

            @if ($submitted)
                <x-ui.alert type="success" title="Thank you for your feedback" class="mt-8">
                    We read every response and use it to improve our screening activities.
                </x-ui.alert>
                <div class="mt-8">
                    <x-ui.button :href="route('home')" variant="secondary">Back to the home page</x-ui.button>
                </div>
            @elseif (! $booking->acceptsFeedback())
                <x-ui.alert type="info" class="mt-8">
                    @if ($booking->feedback()->exists())
                        Feedback for this activity has already been received. Thank you.
                    @else
                        Feedback can be given once the activity has been completed.
                    @endif
                </x-ui.alert>
            @else
                <p class="mt-3 text-base leading-7 text-slate-600">Thank you for working with us on the {{ $booking->service->name }} activity. Your feedback takes less than a minute.</p>
                <div class="mt-8 rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-200/80">
                    @include('partials.feedback-form', ['action' => $submitUrl])
                </div>
            @endif
        </div>
    </section>
</x-layouts.public>
