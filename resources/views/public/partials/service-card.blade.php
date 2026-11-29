@php($compact = $compact ?? false)
{{-- $headingLevel: 2 when the cards sit directly under the page heading (services page), 3 inside a section. --}}
@php($headingTag = 'h'.((int) ($headingLevel ?? 3)))

<article class="flex h-full flex-col rounded-2xl bg-white p-6 shadow-card ring-1 ring-slate-200/80 transition hover:shadow-raised hover:ring-brand-200">
    <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100">
        <x-ui.icon name="eye" />
    </span>
    <{{ $headingTag }} class="mt-5 text-lg font-semibold">{{ $service->name }}</{{ $headingTag }}>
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
    @unless ($compact)
        <div class="mt-auto pt-6">
            <x-site.request-button size="sm" variant="secondary" />
        </div>
    @endunless
</article>
