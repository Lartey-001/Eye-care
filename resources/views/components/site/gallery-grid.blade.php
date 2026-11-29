@props([
    'entries',
])

{{-- Responsive grid of published gallery entries. Links open the full image; the lightbox module enhances them. --}}
<ul role="list" data-module="lightbox" {{ $attributes->class(['grid gap-4 sm:grid-cols-2 lg:grid-cols-3']) }}>
    @foreach ($entries as $entry)
        <li>
            <figure class="group overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-slate-200/80">
                <a
                    href="{{ $entry->imageUrl('large') }}"
                    data-lightbox-item
                    data-caption="{{ $entry->caption ?: $entry->title }}"
                    data-details="{{ $entry->publicEventDetails() }}"
                    class="block overflow-hidden focus-visible:outline-offset-[-2px]"
                >
                    <img
                        src="{{ $entry->imageUrl('thumb') }}"
                        alt="{{ $entry->altText() }}"
                        @if ($entry->width && $entry->height) width="{{ $entry->width }}" height="{{ $entry->height }}" @endif
                        loading="lazy"
                        decoding="async"
                        class="aspect-[4/3] w-full bg-slate-100 object-cover transition duration-300 group-hover:scale-[1.03]"
                    >
                    <span class="sr-only">Enlarge photograph: {{ $entry->title }}</span>
                </a>
                <figcaption class="px-4 py-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-medium text-ink-950">{{ $entry->title }}</p>
                        @if ($entry->category)
                            <x-ui.badge tone="brand" class="shrink-0">{{ $entry->category->name }}</x-ui.badge>
                        @endif
                    </div>
                    @if ($entry->caption)
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $entry->caption }}</p>
                    @endif
                    @if ($details = $entry->publicEventDetails())
                        <p class="mt-1.5 text-xs text-slate-500">{{ $details }}</p>
                    @endif
                </figcaption>
            </figure>
        </li>
    @endforeach
</ul>
