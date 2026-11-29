<x-layouts.admin title="Emails">
    <x-ui.page-header title="Emails" description="Change the subject line and opening message of the emails sent to people who request a screening. Booking details, links and buttons are always added automatically.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.email-log.index')" variant="secondary" icon="inbox">Emails sent</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mt-8" :padding="false">
        <ul role="list" class="divide-y divide-slate-100">
            @foreach ($definitions as $key => $definition)
                @php($template = $templates->get($key))
                <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="min-w-0">
                        <a href="{{ route('admin.email-templates.edit', $key) }}" class="inline-block py-1.5 font-medium text-ink-950 hover:text-brand-700">{{ $definition['name'] }}</a>
                        <p class="text-sm text-slate-600">{{ $definition['sent'] }}</p>
                    </div>
                    <div class="shrink-0">
                        @if ($template?->is_active)
                            <x-ui.badge tone="success">Custom wording</x-ui.badge>
                        @elseif ($template)
                            <x-ui.badge tone="warning">Draft (not in use)</x-ui.badge>
                        @else
                            <x-ui.badge tone="neutral">Standard wording</x-ui.badge>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    <p class="mt-6 text-sm text-slate-500">Emails to administrators and staff (new requests, client responses, staff reminders) use the standard wording.</p>
</x-layouts.admin>
