@php($editing = $staff->exists)

<x-layouts.admin :title="$editing ? 'Edit '.$staff->name : 'Add staff member'">
    <a href="{{ route('admin.staff.index') }}" class="inline-flex min-h-9 items-center gap-1 text-sm font-medium text-slate-600 hover:text-ink-950">
        <x-ui.icon name="chevron-left" class="size-4" /> All staff
    </a>

    <x-ui.page-header class="mt-4" :title="$editing ? $staff->name : 'Add staff member'" :description="$editing ? null : 'Staff do not sign in; their email address is used for activity reminders.'" />

    <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <form method="POST" action="{{ $editing ? route('admin.staff.update', $staff) : route('admin.staff.store') }}" class="grid gap-5 sm:grid-cols-2">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif
                <div class="sm:col-span-2">
                    <x-form.input name="name" label="Full name" :value="$staff->name" autocomplete="off" required />
                </div>
                <x-form.input name="email" type="email" label="Email address" :value="$staff->email" autocomplete="off" required />
                <x-form.input name="phone" type="tel" label="Phone number" :value="$staff->phone" autocomplete="off" hint="Optional" />
                <div class="sm:col-span-2">
                    <x-form.input name="job_title" label="Role" :value="$staff->job_title" hint="For example Optometrist or Ophthalmic Nurse." />
                </div>
                <div class="flex gap-3 sm:col-span-2">
                    <x-ui.button>{{ $editing ? 'Save changes' : 'Add staff member' }}</x-ui.button>
                    <x-ui.button :href="route('admin.staff.index')" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @if ($editing)
            <x-ui.card title="Upcoming assignments">
                @if ($staff->bookings->isEmpty())
                    <p class="text-sm text-slate-500">No upcoming activities.</p>
                @else
                    <ul role="list" class="space-y-3 text-sm">
                        @foreach ($staff->bookings as $booking)
                            <li>
                                <a href="{{ route('admin.bookings.show', $booking) }}" class="font-medium text-brand-700 hover:underline">{{ $booking->reference }}</a>
                                <p class="text-slate-600">{{ $booking->scheduled_date->format('D j M Y') }}{{ $booking->timeRange() ? ', '.$booking->timeRange() : '' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        @endif
    </div>
</x-layouts.admin>
