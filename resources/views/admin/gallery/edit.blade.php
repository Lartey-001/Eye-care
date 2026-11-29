@php($state = $entry->state())

<x-layouts.admin :title="$entry->title">
    <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> Gallery
    </a>

    <x-ui.page-header class="mt-4" :title="$entry->title" :eyebrow="'Uploaded '.$entry->created_at->format('j F Y').($entry->uploader ? ' by '.$entry->uploader->name : '')">
        <x-slot:actions>
            @if ($state === 'published')
                <form method="POST" action="{{ route('admin.gallery.unpublish', $entry) }}">
                    @csrf
                    <x-ui.button variant="secondary">Unpublish</x-ui.button>
                </form>
            @elseif ($state === 'draft')
                <form method="POST" action="{{ route('admin.gallery.publish', $entry) }}">
                    @csrf
                    <x-ui.button icon="check-circle">Publish</x-ui.button>
                </form>
            @elseif ($state === 'failed')
                <form method="POST" action="{{ route('admin.gallery.retry', $entry) }}">
                    @csrf
                    <x-ui.button variant="secondary">Try processing again</x-ui.button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :padding="false">
                <div class="aspect-[4/3] overflow-hidden rounded-t-2xl bg-slate-100">
                    @if ($entry->isProcessed())
                        <img src="{{ $entry->imageUrl('large') }}" alt="{{ $entry->altText() }}" class="size-full object-contain">
                    @else
                        <div class="flex size-full flex-col items-center justify-center gap-2 text-slate-500">
                            <x-ui.icon name="photo" class="size-10" />
                            <span class="text-sm">{{ $state === 'failed' ? 'Processing failed: '.$entry->processing_error : 'Being prepared…' }}</span>
                        </div>
                    @endif
                </div>
                <dl class="grid grid-cols-2 gap-4 p-5 text-sm">
                    <div><dt class="text-slate-500">Status</dt><dd class="mt-0.5 font-medium text-ink-950">{{ ucfirst($state) }}</dd></div>
                    <div><dt class="text-slate-500">Size</dt><dd class="mt-0.5 font-medium text-ink-950">{{ $entry->width ? $entry->width.' × '.$entry->height : '—' }}</dd></div>
                    @if ($entry->published_at)
                        <div class="col-span-2"><dt class="text-slate-500">Published</dt><dd class="mt-0.5 font-medium text-ink-950">{{ $entry->published_at->format('j M Y, H:i') }}{{ $entry->publisher ? ' by '.$entry->publisher->name : '' }}</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            <x-ui.card title="Consent">
                @if ($entry->consentRecord)
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-slate-500">Record</dt><dd class="mt-0.5 font-medium text-ink-950">{{ $entry->consentRecord->label }}</dd></div>
                        <div><dt class="text-slate-500">Given by</dt><dd class="mt-0.5 font-medium text-ink-950">{{ $entry->consentRecord->given_by ?? '—' }}</dd></div>
                        <div><dt class="text-slate-500">Date · reference</dt><dd class="mt-0.5 font-medium text-ink-950">{{ $entry->consentRecord->consent_date?->format('j M Y') ?? '—' }} · {{ $entry->consentRecord->form_reference ?? '—' }}</dd></div>
                    </dl>
                    @unless ($entry->consentRecord->isComplete())
                        <x-ui.alert type="warning" class="mt-4">This consent record is incomplete, so the photograph cannot be published.</x-ui.alert>
                    @endunless
                    <x-ui.button :href="route('admin.consent.edit', $entry->consentRecord)" variant="secondary" size="sm" class="mt-4">Open consent record</x-ui.button>
                @else
                    <x-ui.alert type="warning">No consent record. Choose one below before publishing.</x-ui.alert>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6 lg:col-span-3">
            <x-ui.card title="Details">
                <form method="POST" action="{{ route('admin.gallery.update', $entry) }}" class="grid gap-5 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-2">
                        <x-form.input name="title" label="Title" :value="$entry->title" required />
                    </div>
                    <div class="sm:col-span-2">
                        <x-form.textarea name="caption" label="Caption" rows="2" :value="$entry->caption" hint="Shown on the website. Never include names, health details or contact details." />
                    </div>
                    <x-form.select name="gallery_category_id" label="Category" :options="$categories->pluck('name', 'id')->all()" :value="$entry->gallery_category_id" placeholder="No category" />
                    <x-form.select name="consent_record_id" label="Consent record" :options="$consentRecords->mapWithKeys(fn ($record) => [$record->id => $record->displayName().($record->isComplete() ? '' : ' (incomplete)')])->all()" :value="$entry->consent_record_id" placeholder="None" />
                    <x-form.input name="event_date" type="date" label="Event date" :value="$entry->event_date?->toDateString()" :max="today()->toDateString()" />
                    <x-form.input name="event_location" label="Event location" :value="$entry->event_location" />
                    <div class="sm:col-span-2">
                        <x-form.checkbox name="show_event_details" label="Show the event date and location on the website" :checked="$entry->show_event_details" />
                    </div>
                    <fieldset class="sm:col-span-2">
                        <legend class="text-sm font-medium text-ink-900">Are children pictured? <span class="text-red-700" aria-hidden="true">*</span></legend>
                        <div class="mt-2 flex gap-3">
                            @foreach (['1' => 'Yes', '0' => 'No'] as $value => $label)
                                <label class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm ring-1 ring-slate-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-brand-500">
                                    <input type="radio" name="minors_pictured" value="{{ $value }}" class="accent-brand-700" @checked((string) old('minors_pictured', $entry->minors_pictured === null ? '' : (int) $entry->minors_pictured) === $value) required>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('minors_pictured')<p class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="sm:col-span-2">
                        <x-ui.button>Save details</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Remove photograph">
                <p class="text-sm text-slate-600">Deletes the image files permanently and removes the photograph from the website. The action is recorded in the audit log.</p>
                <details class="mt-3 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="cursor-pointer list-none text-sm font-semibold text-red-700 hover:underline">Remove…</summary>
                    <form method="POST" action="{{ route('admin.gallery.destroy', $entry) }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <x-ui.button variant="danger" size="sm">Yes, remove this photograph</x-ui.button>
                    </form>
                </details>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
