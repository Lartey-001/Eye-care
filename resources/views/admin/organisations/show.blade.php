@php
    // Only the contact form that was submitted shows its old input and errors.
    $submittedContact = (string) old('_contact');
@endphp

<x-layouts.admin :title="$organisation->name">
    <a href="{{ route('admin.organisations.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> All organisations
    </a>

    <x-ui.page-header class="mt-4" :title="$organisation->name" :eyebrow="$organisation->type->label()">
        <x-slot:actions>
            <x-ui.button :href="route('admin.organisations.edit', $organisation)" variant="secondary">Edit details</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="'Booking history ('.$organisation->bookings->count().')'" :padding="false">
                @include('admin.partials.booking-history', ['bookings' => $organisation->bookings, 'emptyText' => 'No bookings are linked to this organisation yet.'])
            </x-ui.card>

            @if ($possibleMatches->isNotEmpty())
                <x-ui.card title="Unlinked requests with this name" description="Requests made under the same organisation name that are not yet linked.">
                    <ul role="list" class="divide-y divide-slate-100">
                        @foreach ($possibleMatches as $booking)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="text-sm">
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-medium text-brand-700 hover:underline">{{ $booking->reference }}</a>
                                    <span class="text-slate-600">· {{ $booking->contact_name }} · {{ $booking->created_at->format('j M Y') }}</span>
                                </div>
                                <form method="POST" action="{{ route('admin.bookings.organisation', $booking) }}">
                                    @csrf
                                    <input type="hidden" name="organisation_id" value="{{ $organisation->id }}">
                                    <x-ui.button size="sm" variant="secondary">Link</x-ui.button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            <x-ui.card title="Contacts">
                @if ($organisation->contacts->isEmpty())
                    <p class="text-sm text-slate-500">No contacts yet.</p>
                @else
                    <ul role="list" class="divide-y divide-slate-100">
                        @foreach ($organisation->contacts as $contact)
                            @php($useOld = $submittedContact === (string) $contact->id)
                            <li class="py-4 first:pt-0">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 text-sm">
                                        <p class="flex flex-wrap items-center gap-2 font-medium text-ink-950">
                                            {{ $contact->name }}
                                            @if ($contact->is_primary)<x-ui.badge tone="success">Primary</x-ui.badge>@endif
                                            @if ($contact->user)
                                                <a href="{{ route('admin.clients.show', $contact->user) }}" class="text-xs font-medium text-brand-700 hover:underline">Client account</a>
                                            @endif
                                        </p>
                                        <p class="text-slate-600">{{ collect([$contact->position, $contact->email, $contact->phone])->filter()->join(' · ') }}</p>
                                    </div>
                                </div>
                                <details class="mt-2 [&_summary::-webkit-details-marker]:hidden" @if ($useOld && $errors->any()) open @endif>
                                    <summary class="cursor-pointer list-none text-sm font-medium text-brand-700 hover:underline">Edit or remove</summary>
                                    <form method="POST" action="{{ route('admin.organisations.contacts.update', [$organisation, $contact]) }}" class="mt-3 grid gap-4 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="_contact" value="{{ $contact->id }}">
                                        <x-form.input name="name" :id="'contact-'.$contact->id.'-name'" label="Name" :value="$contact->name" :use-old="$useOld" required />
                                        <x-form.input name="position" :id="'contact-'.$contact->id.'-position'" label="Role" :value="$contact->position" :use-old="$useOld" />
                                        <x-form.input name="email" :id="'contact-'.$contact->id.'-email'" type="email" label="Email" :value="$contact->email" :use-old="$useOld" />
                                        <x-form.input name="phone" :id="'contact-'.$contact->id.'-phone'" type="tel" label="Phone" :value="$contact->phone" :use-old="$useOld" />
                                        <div class="sm:col-span-2">
                                            <x-form.checkbox name="is_primary" :id="'contact-'.$contact->id.'-primary'" label="Primary contact" :checked="$contact->is_primary" :use-old="$useOld" />
                                        </div>
                                        <div class="sm:col-span-2"><x-ui.button size="sm">Save contact</x-ui.button></div>
                                    </form>
                                    <form method="POST" action="{{ route('admin.organisations.contacts.destroy', [$organisation, $contact]) }}" class="mt-3">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button size="sm" variant="ghost" class="text-red-700">Remove contact</x-ui.button>
                                    </form>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @php($useOld = $submittedContact === 'new')
                <details class="mt-4 border-t border-slate-100 pt-4 [&_summary::-webkit-details-marker]:hidden" @if (($useOld && $errors->any()) || $organisation->contacts->isEmpty()) open @endif>
                    <summary class="cursor-pointer list-none text-sm font-semibold text-brand-700 hover:underline">Add a contact</summary>
                    <form method="POST" action="{{ route('admin.organisations.contacts.store', $organisation) }}" class="mt-3 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <input type="hidden" name="_contact" value="new">
                        <x-form.input name="name" id="contact-new-name" label="Name" :use-old="$useOld" required />
                        <x-form.input name="position" id="contact-new-position" label="Role" :use-old="$useOld" hint="For example Head teacher." />
                        <x-form.input name="email" id="contact-new-email" type="email" label="Email" :use-old="$useOld" />
                        <x-form.input name="phone" id="contact-new-phone" type="tel" label="Phone" :use-old="$useOld" />
                        <div class="sm:col-span-2">
                            <x-form.checkbox name="is_primary" id="contact-new-primary" label="Primary contact" :use-old="$useOld" />
                        </div>
                        <div class="sm:col-span-2"><x-ui.button size="sm">Add contact</x-ui.button></div>
                    </form>
                </details>
            </x-ui.card>
        </div>

        <x-ui.card title="Details">
            <dl class="space-y-4 text-sm">
                @foreach (['Email' => $organisation->email, 'Phone' => $organisation->phone, 'Address' => $organisation->address, 'Town or city' => $organisation->town_city, 'Region' => $organisation->region] as $label => $value)
                    <div>
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-medium break-words text-ink-950">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>
    </div>
</x-layouts.admin>
