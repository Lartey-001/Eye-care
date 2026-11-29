{{-- The booking journey, reflecting the workflow in §5 of the client review document. --}}
<ol role="list" class="{{ trim('grid gap-5 sm:grid-cols-2 lg:grid-cols-4 '.($class ?? '')) }}">
    @foreach ([
        ['icon' => 'clipboard-check', 'title' => 'Send your request', 'text' => 'Tell us who the screening is for, the service, your preferred date and the location. You receive a booking reference by email.'],
        ['icon' => 'document-text', 'title' => 'We review it', 'text' => 'Our team checks availability and the details of your request.'],
        ['icon' => 'calendar', 'title' => 'We confirm the arrangements', 'text' => 'We confirm your date or propose an alternative for you to accept, then assign our team.'],
        ['icon' => 'eye', 'title' => 'Screening day', 'text' => 'We carry out the screening and send you a reminder beforehand and a thank-you afterwards.'],
    ] as $index => $step)
        <li class="relative rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-200/80">
            <div class="flex items-center justify-between">
                <span class="flex size-11 items-center justify-center rounded-xl bg-brand-700 text-white shadow-card">
                    <x-ui.icon :name="$step['icon']" />
                </span>
                <span class="text-4xl font-semibold text-slate-200 tabular-nums" aria-hidden="true">{{ $index + 1 }}</span>
            </div>
            <h3 class="mt-5 font-semibold"><span class="sr-only">Step {{ $index + 1 }}: </span>{{ $step['title'] }}</h3>
            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $step['text'] }}</p>
        </li>
    @endforeach
</ol>
