<x-layouts.admin title="Consent records">
    <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> Gallery
    </a>

    <x-ui.page-header class="mt-4" title="Consent records" description="Permission to publish photographs. One record usually covers all photographs from an event. New records are created when uploading.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.gallery.upload')" icon="plus">Upload with new consent</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mt-8" :padding="$records->isEmpty()">
        @if ($records->isEmpty())
            <x-ui.empty-state icon="document-text" title="No consent records yet" description="Consent is recorded when you upload photographs." />
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($records as $record)
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <a href="{{ route('admin.consent.edit', $record) }}" class="inline-block py-1.5 font-medium text-ink-950 hover:text-brand-700">{{ $record->label ?? 'Untitled consent' }}</a>
                            <p class="text-sm text-slate-600">{{ $record->given_by ?? '—' }} · {{ $record->consent_date?->format('j M Y') ?? 'no date' }} · {{ $record->form_reference ?? 'no reference' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge :tone="$record->isComplete() ? 'success' : 'danger'">{{ $record->isComplete() ? 'Complete' : 'Incomplete' }}</x-ui.badge>
                            @if ($record->form_file_path)
                                <x-ui.badge tone="neutral">Signed form attached</x-ui.badge>
                            @endif
                            <a href="{{ route('admin.gallery.index', ['consent' => $record->id]) }}" class="inline-block py-1.5 text-sm font-medium text-brand-700 hover:underline">{{ $record->gallery_entries_count }} {{ \Illuminate\Support\Str::plural('photo', $record->gallery_entries_count) }} ({{ $record->published_count }} published)</a>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($records->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.admin>
