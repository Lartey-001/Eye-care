<x-layouts.public title="Gallery" description="Photographs from our eye-screening activities at schools, workplaces, churches and communities.">
    <x-site.page-hero
        eyebrow="Gallery"
        title="Our screening activities"
        description="A selection of photographs from screening activities and eye-health programmes, shared with the permission of those pictured."
    />

    <section class="px-4 py-14 sm:px-6 sm:py-16 lg:px-8">
        <div class="mx-auto max-w-7xl">
            @if ($categories->isNotEmpty())
                <nav aria-label="Gallery categories" class="-mx-1 mb-8 flex flex-wrap gap-2">
                    @foreach ([null, ...$categories] as $category)
                        @php($isActive = $category === null ? $activeCategory === null : $activeCategory?->is($category))
                        <a
                            href="{{ route('gallery', $category ? ['category' => $category->slug] : []) }}"
                            @if ($isActive) aria-current="page" @endif
                            @class([
                                'mx-1 rounded-full px-4 py-2 text-sm font-medium ring-1 ring-inset transition-colors',
                                'bg-brand-700 text-white ring-brand-700' => $isActive,
                                'bg-white text-slate-700 ring-slate-300 hover:bg-slate-50' => ! $isActive,
                            ])
                        >{{ $category?->name ?? 'All' }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($entries->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        icon="photo"
                        title="Photographs coming soon"
                        description="We will share photographs from our screening activities here."
                    />
                </x-ui.card>
            @else
                <x-site.gallery-grid :entries="$entries" />

                <div class="mt-10">
                    {{ $entries->links() }}
                </div>
            @endif
        </div>
    </section>
</x-layouts.public>
