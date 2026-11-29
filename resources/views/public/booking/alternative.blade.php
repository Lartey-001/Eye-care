<x-layouts.public title="Respond to our proposal" :indexable="false">
    <section class="px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-2xl">
            @if ($outcome === 'accepted')
                <x-ui.alert type="success" title="Thank you, you have accepted the proposal" class="mb-8">
                    Your request is now confirmed for {{ $alternative->proposed_date->format('l j F Y') }}. We will send the final details once our team is assigned.
                </x-ui.alert>
            @elseif ($outcome === 'declined')
                <x-ui.alert type="info" title="Thank you for letting us know" class="mb-8">
                    You have declined the proposal. Our team will review your request again and be in touch.
                </x-ui.alert>
            @elseif ($outcome === 'unavailable' || ! $alternative->isPending())
                <x-ui.alert type="warning" title="This proposal can no longer be answered" class="mb-8">
                    It has already been answered or replaced by a newer proposal. You can check the current status of your request using "Track a request".
                </x-ui.alert>
            @endif

            <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Request {{ $booking->reference }}</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">We have proposed an alternative</h1>
            <p class="mt-3 text-base leading-7 text-slate-600">Hello {{ $booking->contact_name }}, we could not arrange your {{ $booking->service->name }} exactly as requested. Please let us know whether the arrangement below works for you.</p>

            <dl class="mt-8 divide-y divide-slate-100 rounded-2xl bg-white shadow-card ring-1 ring-slate-200/80">
                <div class="grid grid-cols-3 gap-4 px-5 py-4">
                    <dt class="text-sm text-slate-500">Proposed date</dt>
                    <dd class="col-span-2 font-semibold text-ink-950">{{ $alternative->proposed_date->format('l j F Y') }}</dd>
                </div>
                @if ($alternative->timeRange())
                    <div class="grid grid-cols-3 gap-4 px-5 py-4">
                        <dt class="text-sm text-slate-500">Time</dt>
                        <dd class="col-span-2 font-medium text-ink-950">{{ $alternative->timeRange() }}</dd>
                    </div>
                @endif
                <div class="grid grid-cols-3 gap-4 px-5 py-4">
                    <dt class="text-sm text-slate-500">Venue</dt>
                    <dd class="col-span-2 font-medium text-ink-950">{{ $alternative->venue ?? $booking->location }}</dd>
                </div>
                @if ($alternative->message)
                    <div class="grid grid-cols-3 gap-4 px-5 py-4">
                        <dt class="text-sm text-slate-500">Message from our team</dt>
                        <dd class="col-span-2 text-sm leading-6 whitespace-pre-line text-ink-950">{{ $alternative->message }}</dd>
                    </div>
                @endif
                <div class="grid grid-cols-3 gap-4 px-5 py-4">
                    <dt class="text-sm text-slate-500">Your original request</dt>
                    <dd class="col-span-2 text-sm text-slate-700">{{ $booking->preferred_date->format('l j F Y') }} · {{ $booking->location }}</dd>
                </div>
            </dl>

            @if ($acceptUrl && $alternative->isPending())
                <div class="mt-8 grid gap-4 sm:grid-cols-2">
                    <form method="POST" action="{{ $acceptUrl }}" class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80">
                        @csrf
                        <h2 class="font-semibold">This works for us</h2>
                        <p class="mt-1 text-sm text-slate-600">Your request will be confirmed for the proposed date.</p>
                        <x-ui.button block class="mt-4" icon="check-circle">Accept proposal</x-ui.button>
                    </form>

                    <form method="POST" action="{{ $declineUrl }}" class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-slate-200/80">
                        @csrf
                        <h2 class="font-semibold">This does not work</h2>
                        <div class="mt-3">
                            <x-form.textarea name="note" label="Tell us what would suit you (optional)" rows="2" />
                        </div>
                        <x-ui.button variant="secondary" block class="mt-4">Decline proposal</x-ui.button>
                    </form>
                </div>
            @endif

            <p class="mt-8 text-center text-sm text-slate-600">
                <a href="{{ route('tracking.show') }}" class="font-medium text-brand-700 underline underline-offset-4">Track your request</a>
                · Questions? <a href="{{ route('contact') }}" class="font-medium text-brand-700 underline underline-offset-4">Contact us</a>
            </p>
        </div>
    </section>
</x-layouts.public>
