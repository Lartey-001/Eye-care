@php
    $stateBadge = ['published' => ['success', 'Published'], 'draft' => ['neutral', 'Draft'], 'processing' => ['info', 'Processing…'], 'failed' => ['danger', 'Processing failed']];
@endphp

<x-layouts.admin title="Gallery">
    @if ($stillProcessing)
        <div data-module="auto-refresh" data-seconds="8" class="mb-4 rounded-lg bg-sky-50 px-4 py-2 text-sm text-sky-900 ring-1 ring-sky-200" role="status">
            Some photographs are still being prepared. This page refreshes automatically; you can also reload it.
        </div>
    @endif

    <x-ui.page-header title="Gallery" description="Photographs from screening activities. Only published photographs appear on the website.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.consent.index')" variant="secondary" icon="document-text">Consent records</x-ui.button>
            <x-ui.button :href="route('admin.gallery.upload')" icon="plus">Upload photographs</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($activeConsent)
        <x-ui.alert type="info" class="mt-6">
            Showing photographs covered by <strong>{{ $activeConsent->displayName() }}</strong>.
            <a href="{{ route('admin.gallery.index') }}" class="font-medium underline">Show all</a>
        </x-ui.alert>
    @endif

    <form method="GET" action="{{ route('admin.gallery.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        @if ($activeConsent)<input type="hidden" name="consent" value="{{ $activeConsent->id }}">@endif
        <div>
            <label for="state" class="block text-sm font-medium text-ink-900">Status</label>
            <select id="state" name="state" class="form-control mt-2 w-44">
                <option value="">All</option>
                @foreach ($stateBadge as $value => [$tone, $label])
                    <option value="{{ $value }}" @selected(($filters['state'] ?? null) === $value)>{{ rtrim($label, '…') }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="category" class="block text-sm font-medium text-ink-900">Category</label>
            <select id="category" name="category" class="form-control mt-2 w-48">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.button size="sm" variant="secondary">Filter</x-ui.button>
    </form>

    @if ($entries->isEmpty())
        <x-ui.card class="mt-6">
            <x-ui.empty-state icon="photo" title="No photographs here yet" description="Upload photographs from a screening activity to get started.">
                <x-ui.button :href="route('admin.gallery.upload')" icon="plus">Upload photographs</x-ui.button>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <form method="POST" action="{{ route('admin.gallery.bulk') }}" data-module="select-all" class="mt-6">
            @csrf
            <div class="sticky top-16 z-20 flex flex-wrap items-center gap-3 rounded-xl bg-white/95 px-4 py-3 shadow-card ring-1 ring-slate-200 backdrop-blur lg:top-0">
                <label class="hidden items-center gap-2 text-sm font-medium text-ink-900 js:flex">
                    <input type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-brand-700"> Select all
                </label>
                <span data-selected-count class="text-sm text-slate-500"></span>
                <div class="ml-auto flex gap-2">
                    <x-ui.button name="action" value="publish" size="sm" icon="check-circle">Publish selected</x-ui.button>
                    <x-ui.button name="action" value="unpublish" size="sm" variant="secondary">Unpublish selected</x-ui.button>
                </div>
            </div>
            @error('entries')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror

            <ul role="list" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($entries as $entry)
                    @php([$tone, $stateLabel] = $stateBadge[$entry->state()])
                    <li class="overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-slate-200/80">
                        <div class="relative aspect-[4/3] bg-slate-100">
                            @if ($entry->isProcessed())
                                <img src="{{ $entry->imageUrl('thumb') }}" alt="{{ $entry->altText() }}" loading="lazy" class="size-full object-cover">
                            @else
                                <div class="flex size-full items-center justify-center text-slate-400"><x-ui.icon name="photo" class="size-10" /></div>
                            @endif
                            <label class="absolute top-2 left-2 rounded-md bg-white/90 p-1.5 shadow-card">
                                <span class="sr-only">Select {{ $entry->title }}</span>
                                <input type="checkbox" name="entries[]" value="{{ $entry->id }}" data-select-item class="size-4 rounded border-slate-300 accent-brand-700">
                            </label>
                            <x-ui.badge :tone="$tone" class="absolute top-2 right-2">{{ $stateLabel }}</x-ui.badge>
                        </div>
                        <div class="p-4">
                            <a href="{{ route('admin.gallery.edit', $entry) }}" class="block truncate font-medium text-ink-950 hover:text-brand-700">{{ $entry->title }}</a>
                            <p class="mt-0.5 truncate text-xs text-slate-500">
                                {{ $entry->category?->name ?? 'No category' }} · {{ $entry->minors_pictured ? 'Children pictured' : 'No children' }}
                            </p>
                            <p class="mt-0.5 truncate text-xs {{ $entry->consentRecord?->isComplete() ? 'text-slate-500' : 'font-medium text-red-700' }}">
                                {{ $entry->consentRecord ? 'Consent: '.$entry->consentRecord->displayName() : 'No consent record' }}
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </form>

        @if ($entries->hasPages())
            <div class="mt-6">{{ $entries->links() }}</div>
        @endif
    @endif
</x-layouts.admin>
