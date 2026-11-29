<x-layouts.admin :title="$client->name">
    <a href="{{ route('admin.clients.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> All clients
    </a>

    <x-ui.page-header class="mt-4" :title="$client->name" :eyebrow="'Client since '.$client->created_at->format('j F Y')">
        <x-slot:actions>
            @unless ($client->is_active)
                <x-ui.badge tone="danger" class="px-3 py-1 text-sm">Deactivated</x-ui.badge>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card :title="'Booking history ('.$client->bookings->count().')'" :padding="false">
                @include('admin.partials.booking-history', ['bookings' => $client->bookings, 'emptyText' => 'This client has not made a booking with their account.'])
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Profile">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-slate-500">Email</dt>
                        <dd class="mt-0.5 font-medium break-all"><a href="mailto:{{ $client->email }}" class="text-brand-700 hover:underline">{{ $client->email }}</a> <span class="font-normal text-slate-500">({{ $client->hasConfirmedEmail() ? 'confirmed' : 'not confirmed' }})</span></dd>
                    </div>
                    @foreach (['Phone' => $client->clientProfile?->phone, 'Town or city' => $client->clientProfile?->town_city, 'Region' => $client->clientProfile?->region] as $label => $value)
                        <div>
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium text-ink-950">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                    <div>
                        <dt class="text-slate-500">Last signed in</dt>
                        <dd class="mt-0.5 font-medium text-ink-950">{{ $client->last_login_at?->format('j M Y, H:i') ?? 'Never' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Organisations">
                @if ($client->organisationContacts->isEmpty())
                    <p class="text-sm text-slate-500">Not a contact for any organisation.</p>
                @else
                    <ul role="list" class="space-y-3 text-sm">
                        @foreach ($client->organisationContacts as $contact)
                            <li>
                                @can(\App\Enums\Permission::ManageOrganisations->value)
                                    <a href="{{ route('admin.organisations.show', $contact->organisation) }}" class="font-medium text-brand-700 hover:underline">{{ $contact->organisation->name }}</a>
                                @else
                                    <span class="font-medium text-ink-950">{{ $contact->organisation->name }}</span>
                                @endcan
                                <p class="text-slate-600">{{ collect([$contact->position, $contact->is_primary ? 'Primary contact' : null])->filter()->join(' · ') ?: 'Contact' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            @can(\App\Enums\Permission::ManageUsers->value)
                <x-ui.card title="Account access">
                    <p class="text-sm text-slate-600">
                        {{ $client->is_active
                            ? 'Deactivating signs the client out and stops them signing in. Their bookings and history are kept, and they can be reactivated at any time.'
                            : 'This account is deactivated. Reactivating lets the client sign in again with their existing password.' }}
                    </p>
                    <details class="mt-3 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="cursor-pointer list-none text-sm font-semibold {{ $client->is_active ? 'text-red-700' : 'text-brand-700' }} hover:underline">{{ $client->is_active ? 'Deactivate account…' : 'Reactivate account…' }}</summary>
                        <form method="POST" action="{{ route('admin.clients.toggle', $client) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <x-ui.button :variant="$client->is_active ? 'danger' : 'primary'" size="sm">{{ $client->is_active ? 'Yes, deactivate' : 'Yes, reactivate' }}</x-ui.button>
                        </form>
                    </details>
                </x-ui.card>
            @endcan
        </div>
    </div>
</x-layouts.admin>
