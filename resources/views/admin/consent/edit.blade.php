<x-layouts.admin :title="$record->label ?? 'Consent record'">
    <a href="{{ route('admin.consent.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> Consent records
    </a>

    <x-ui.page-header class="mt-4" :title="$record->label ?? 'Consent record'" :description="$record->gallery_entries_count.' '.\Illuminate\Support\Str::plural('photograph', $record->gallery_entries_count).' covered by this record.'">
        <x-slot:actions>
            <x-ui.button :href="route('admin.gallery.index', ['consent' => $record->id])" variant="secondary" icon="photo">View photographs</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Consent details" class="lg:col-span-2">
            @unless ($record->isComplete())
                <x-ui.alert type="warning" class="mb-5">This record is incomplete. Photographs covered by it cannot be published until consent is confirmed and the person, date and form reference are filled in.</x-ui.alert>
            @endunless

            <form method="POST" action="{{ route('admin.consent.update', $record) }}" enctype="multipart/form-data" class="grid gap-5 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <div class="sm:col-span-2">
                    <x-form.input name="label" label="Event name" :value="$record->label" required hint="For example: St Mary's Primary screening, March 2027." />
                </div>
                <div class="sm:col-span-2">
                    <input type="hidden" name="consent_obtained" value="0">
                    <x-form.checkbox name="consent_obtained" label="Consent to publish these photographs has been obtained" description="Unticking this unpublishes every photograph covered by the record." :checked="$record->consent_obtained" />
                </div>
                <x-form.input name="given_by" label="Given by" :value="$record->given_by" hint="Name and role, e.g. head teacher." />
                <x-form.input name="consent_date" type="date" label="Date given" :value="$record->consent_date?->toDateString()" :max="today()->toDateString()" />
                <x-form.input name="form_reference" label="Signed form reference" :value="$record->form_reference" />
                <div>
                    <label for="form_file" class="block text-sm font-medium text-ink-900">{{ $record->form_file_path ? 'Replace signed form' : 'Scan of the signed form' }} <span class="font-normal text-slate-500">(optional)</span></label>
                    <input id="form_file" name="form_file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-ink-900 hover:file:bg-slate-200">
                    <p class="mt-1.5 text-sm text-slate-500">PDF, JPG or PNG, up to 10 MB. Stored privately.</p>
                    @error('form_file')<p class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <x-form.textarea name="notes" label="Internal notes" rows="3" :value="$record->notes" hint="Not shown on the website." />
                </div>
                <div class="sm:col-span-2">
                    <x-ui.button>Save consent record</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <div class="space-y-6">
            <x-ui.card title="Signed form">
                @if ($record->form_file_path)
                    <p class="text-sm text-slate-600">A scan of the signed form is stored privately.</p>
                    <x-ui.button :href="route('admin.consent.download', $record)" variant="secondary" size="sm" icon="document-text" class="mt-4">Download</x-ui.button>
                @else
                    <p class="text-sm text-slate-600">No scan attached. The paper form reference is recorded instead.</p>
                @endif
            </x-ui.card>

            @if ($record->gallery_entries_count === 0)
                <x-ui.card title="Delete record">
                    <p class="text-sm text-slate-600">This record covers no photographs, so it can be deleted.</p>
                    <details class="mt-3 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="cursor-pointer list-none text-sm font-semibold text-red-700 hover:underline">Delete…</summary>
                        <form method="POST" action="{{ route('admin.consent.destroy', $record) }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <x-ui.button variant="danger" size="sm">Yes, delete this record</x-ui.button>
                        </form>
                    </details>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.admin>
