@php($compact = $compact ?? false)
{{-- $headingLevel: 2 when the cards sit directly under the page heading (services page), 3 inside a section. --}}
@php($headingTag = 'h'.((int) ($headingLevel ?? 3)))
@php($icon = config("eyecare.service_icons.{$service->slug}") ?? config('eyecare.service_icons.default', 'eye'))

<article class="flex h-full flex-col rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-200/80 transition hover:shadow-raised hover:ring-brand-200">
    <span class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100" aria-hidden="true">
        <x-ui.icon :name="$icon" class="size-6" />
    </span>
    <{{ $headingTag }} class="mt-5 text-lg font-semibold text-ink-950">{{ $service->name }}</{{ $headingTag }}>
    @if ($service->summary)
        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $service->summary }}</p>
    @endif
    @if (! $compact && $service->description)
        <p class="mt-3 text-sm leading-6 text-slate-600">{{ $service->description }}</p>
    @endif
    @if (! $compact && ($service->typical_duration_minutes || $service->max_participants))
        <dl class="mt-5 flex flex-wrap gap-2 text-xs">
            @if ($service->typical_duration_minutes)
                <div class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-slate-700">
                    <x-ui.icon name="clock" class="size-3.5" />
                    <dt class="sr-only">Typical duration</dt>
                    <dd>About {{ \Carbon\CarbonInterval::minutes($service->typical_duration_minutes)->cascade()->forHumans(['short' => false]) }}</dd>
                </div>
            @endif
            @if ($service->max_participants)
                <div class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-slate-700">
                    <x-ui.icon name="user-group" class="size-3.5" />
                    <dt class="sr-only">Capacity</dt>
                    <dd>Up to {{ number_format($service->max_participants) }} people</dd>
                </div>
            @endif
        </dl>
    @endif
    <div @class(['mt-auto', 'pt-6' => ! $compact, 'pt-5' => $compact])>
        {{-- Opens the booking form with this service already selected. --}}
        @if ($compact)
            <a href="{{ route('booking.create', ['service' => $service->slug]) }}" class="inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-800 hover:underline">
                Enquire about this service<span class="sr-only">: {{ $service->name }}</span>
                <x-ui.icon name="arrow-right" class="size-4" />
            </a>
        @else
            <x-ui.button :href="route('booking.create', ['service' => $service->slug])" size="sm" variant="secondary" icon="arrow-right">
                Enquire about this service<span class="sr-only">: {{ $service->name }}</span>
            </x-ui.button>
        @endif
    </div>
</article>
