<x-layouts.client title="Profile">
    @php($organisationSubmitted = old('_organisation') !== null)

    <x-ui.page-header title="Profile" description="Your account, contact details and the organisations you represent." />

    @if (session('status') === 'profile-information-updated')
        <x-ui.alert type="success" class="mt-6">Your name and email address have been updated.</x-ui.alert>
    @elseif (session('status') === 'password-updated')
        <x-ui.alert type="success" class="mt-6">Your password has been changed.</x-ui.alert>
    @endif

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <x-ui.card title="Account" description="Your name and the email address you sign in with.">
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-form.input name="name" label="Full name" :value="$user->name" error-bag="updateProfileInformation" :use-old="! $organisationSubmitted" autocomplete="name" required />
                <x-form.input name="email" type="email" label="Email address" :value="$user->email" error-bag="updateProfileInformation" :use-old="! $organisationSubmitted" autocomplete="email" required />
                <x-ui.button>Save account details</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Contact details" description="Helps us reach you about your bookings.">
            <form method="POST" action="{{ route('client.profile.contact') }}" class="grid gap-5 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <div class="sm:col-span-2">
                    <x-form.input name="phone" type="tel" label="Phone number" :value="$profile?->phone" :use-old="! $organisationSubmitted" autocomplete="tel" />
                </div>
                <x-form.input name="town_city" label="Town or city" :value="$profile?->town_city" :use-old="! $organisationSubmitted" autocomplete="address-level2" />
                <x-form.input name="region" label="Region" :value="$profile?->region" :use-old="! $organisationSubmitted" autocomplete="address-level1" />
                <div class="sm:col-span-2">
                    <x-ui.button>Save contact details</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Change password">
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-form.input name="current_password" type="password" label="Current password" error-bag="updatePassword" autocomplete="current-password" required />
                <x-form.input name="password" type="password" label="New password" error-bag="updatePassword" autocomplete="new-password" hint="At least 10 characters, including letters and numbers." required />
                <x-form.input name="password_confirmation" type="password" label="Confirm new password" error-bag="updatePassword" autocomplete="new-password" required />
                <x-ui.button icon="key">Change password</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Organisations" description="Schools, companies or groups you request screenings for.">
            @foreach ($organisationContacts as $contact)
                @php($organisation = $contact->organisation)
                <details class="group mb-4 rounded-xl ring-1 ring-slate-200 [&_summary::-webkit-details-marker]:hidden" @if (old('_organisation') === (string) $organisation->id) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3">
                        <span>
                            <span class="block font-medium text-ink-950">{{ $organisation->name }}</span>
                            <span class="text-sm text-slate-500">{{ $organisation->type->label() }}{{ $contact->position ? ' · '.$contact->position : '' }}</span>
                        </span>
                        <span class="text-sm font-medium text-brand-700">Edit</span>
                    </summary>
                    <div class="border-t border-slate-100 px-4 py-4">
                        @include('client.partials.organisation-form', ['organisation' => $organisation, 'position' => $contact->position, 'action' => route('client.organisations.update', $organisation), 'method' => 'PUT'])
                    </div>
                </details>
            @endforeach

            <details class="group rounded-xl border-2 border-dashed border-slate-200 [&_summary::-webkit-details-marker]:hidden" @if (old('_organisation') === 'new') open @endif>
                <summary class="flex cursor-pointer list-none items-center gap-2 px-4 py-3 text-sm font-semibold text-brand-700">
                    <x-ui.icon name="plus" class="size-4" /> Add an organisation
                </summary>
                <div class="px-4 pb-4">
                    @include('client.partials.organisation-form', ['organisation' => null, 'position' => null, 'action' => route('client.organisations.store'), 'method' => 'POST'])
                </div>
            </details>
        </x-ui.card>
    </div>
</x-layouts.client>
