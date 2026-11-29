@php
    $consentMode = old('consent_mode', $consentRecords->isEmpty() ? 'new' : 'existing');
@endphp

<x-layouts.admin title="Upload photographs">
    <a href="{{ route('admin.gallery.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> Gallery
    </a>

    <x-ui.page-header class="mt-4" title="Upload photographs" description="Describe the event and its consent once, then add all the photographs from it." />

    @if ($errors->any())
        <x-ui.alert type="error" title="Please check the form" class="mt-6">Some details need your attention. The fields concerned are highlighted below.</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('admin.gallery.upload.store') }}" enctype="multipart/form-data" data-module="gallery-upload" class="mt-8 space-y-6" data-max-mb="{{ $maxUploadMb }}" data-max-files="{{ $maxBatch }}">
        @csrf

        {{-- 1. Consent --}}
        <x-ui.card title="1. Consent" description="Every published photograph must be covered by a recorded consent.">
            @if ($consentRecords->isNotEmpty())
                <fieldset class="mb-5">
                    <legend class="sr-only">Consent record</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-form.choice-card name="consent_mode" value="existing" label="Use an existing consent" description="Consent already recorded for this event." :checked="$consentMode === 'existing'" />
                        <x-form.choice-card name="consent_mode" value="new" label="Record a new consent" description="For a new event or new signed form." :checked="$consentMode === 'new'" />
                    </div>
                </fieldset>

                <div data-consent-panel="existing" class="mb-5">
                    <x-form.select name="consent_record_id" label="Consent record" :options="$consentRecords->mapWithKeys(fn ($record) => [$record->id => $record->displayName()])->all()" placeholder="Choose a consent record" />
                </div>
            @else
                <input type="hidden" name="consent_mode" value="new">
            @endif

            <div data-consent-panel="new" class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-form.input name="consent_label" label="Event name" placeholder="e.g. Achimota School screening, March 2026" hint="Used to find this consent again for later uploads." />
                </div>
                <x-form.input name="consent_given_by" label="Consent given by" placeholder="e.g. Mrs Mensah, Head teacher" />
                <x-form.input name="consent_date" type="date" label="Consent date" :max="today()->toDateString()" />
                <x-form.input name="consent_form_reference" label="Consent form reference" placeholder="e.g. CF-2026-014" />
                <div>
                    <label for="consent_form_file" class="block text-sm font-medium text-ink-900">Scan of the signed form <span class="font-normal text-slate-500">(optional)</span></label>
                    <input id="consent_form_file" name="consent_form_file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-ink-900 hover:file:bg-slate-200">
                    <p class="mt-1.5 text-sm text-slate-500">PDF, JPG or PNG. Stored privately; never shown on the website.</p>
                    @error('consent_form_file')<p class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <x-form.checkbox name="consent_obtained" label="Consent to publish these photographs has been obtained" description="Including from a parent or guardian for any children pictured." />
                </div>
            </div>
        </x-ui.card>

        {{-- 2. Details shared by all photographs --}}
        <x-ui.card title="2. About the photographs" description="Applied to every photograph in this upload. You can change individual photographs later.">
            <div class="grid gap-5 sm:grid-cols-2">
                <fieldset class="sm:col-span-2">
                    <legend class="text-sm font-medium text-ink-900">Are children pictured? <span class="text-red-700" aria-hidden="true">*</span></legend>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach (['1' => 'Yes', '0' => 'No'] as $value => $label)
                            <label class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm ring-1 ring-slate-300 has-[:checked]:bg-brand-50 has-[:checked]:ring-brand-500">
                                <input type="radio" name="minors_pictured" value="{{ $value }}" class="accent-brand-700" @checked(old('minors_pictured') === $value) required>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('minors_pictured')<p class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </fieldset>
                <x-form.select name="gallery_category_id" label="Category" :options="$categories->pluck('name', 'id')->all()" placeholder="No category" />
                <x-form.input name="title" label="Title" hint="Optional. Defaults to the event name; photographs are numbered." />
                <div class="sm:col-span-2">
                    <x-form.input name="caption" label="Caption" hint="Optional. Never include names, health details or contact details." />
                </div>
                <x-form.input name="event_date" type="date" label="Event date" :max="today()->toDateString()" />
                <x-form.input name="event_location" label="Event location" />
                <div class="sm:col-span-2">
                    <x-form.checkbox name="show_event_details" label="Show the event date and location on the website" />
                </div>
            </div>
        </x-ui.card>

        {{-- 3. Photographs --}}
        <x-ui.card title="3. Photographs" :description="'JPEG, PNG or WebP, up to '.$maxUploadMb.' MB each and '.$maxBatch.' at a time. Location data and other hidden details are removed automatically.'">
            <label for="photos" data-dropzone class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center transition hover:border-brand-400 hover:bg-brand-50/40 data-[dragging]:border-brand-500 data-[dragging]:bg-brand-50">
                <x-ui.icon name="photo" class="size-10 text-slate-400" />
                <span class="mt-3 text-sm font-semibold text-ink-950">Choose photographs <span class="hidden font-normal text-slate-600 js:inline">or drag them here</span></span>
                <span class="mt-1 text-xs text-slate-500" data-photo-summary aria-live="polite">No photographs selected</span>
                <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="sr-only">
            </label>
            @error('photos')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
            @foreach ($errors->get('photos.*') as $messages)
                <p class="mt-2 text-sm font-medium text-red-700">{{ $messages[0] }}</p>
            @endforeach
            <p data-photo-warning hidden role="alert" class="mt-3 text-sm font-medium text-red-700"></p>
            <ul data-photo-previews role="list" class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-8"></ul>
        </x-ui.card>

        <x-ui.card>
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <x-form.checkbox name="publish_now" label="Publish straight away" description="Otherwise the photographs are saved as drafts for you to review and publish." />
                <x-ui.button size="lg" icon="arrow-right" data-submit>Upload photographs</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</x-layouts.admin>
