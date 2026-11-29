<x-layouts.admin title="Staff">
    <x-ui.page-header title="Staff" description="People who carry out screening activities. They are assigned to activities and receive reminders by email.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.staff.create')" icon="plus">Add staff member</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mt-8" :padding="$staff->isEmpty()">
        @if ($staff->isEmpty())
            <x-ui.empty-state icon="users" title="No staff members yet" description="Add the people who carry out screening activities so you can assign them when scheduling.">
                <x-ui.button :href="route('admin.staff.create')" icon="plus">Add staff member</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul role="list" class="divide-y divide-slate-100">
                @foreach ($staff as $member)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-ink-950">{{ $member->name }}</p>
                                @unless ($member->is_active)
                                    <x-ui.badge tone="neutral">Inactive</x-ui.badge>
                                @endunless
                            </div>
                            <p class="text-sm text-slate-600">{{ collect([$member->job_title, $member->email, $member->phone])->filter()->join(' · ') }}</p>
                            <p class="text-xs text-slate-500">{{ $member->upcoming_count }} upcoming {{ \Illuminate\Support\Str::plural('activity', $member->upcoming_count) }}</p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <x-ui.button :href="route('admin.staff.edit', $member)" variant="secondary" size="sm">Edit</x-ui.button>
                            <form method="POST" action="{{ route('admin.staff.toggle', $member) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button variant="ghost" size="sm">{{ $member->is_active ? 'Deactivate' : 'Reactivate' }}</x-ui.button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</x-layouts.admin>
