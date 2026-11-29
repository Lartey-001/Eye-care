@php
    $period = ['from' => $report->from->toDateString(), 'to' => $report->to->toDateString()];
    $largestMonth = max(1, (int) $byMonth->max());
@endphp

<x-layouts.admin title="Reports">
    <x-ui.page-header title="Reports" :description="'Activity from '.$report->from->format('j M Y').' to '.$report->to->format('j M Y').'.'">
        <x-slot:actions>
            <x-ui.button :href="route('admin.reports.export', ['type' => 'summary'] + $period)" variant="secondary" icon="document-text">Download summary (CSV)</x-ui.button>
            <x-ui.button :href="route('admin.reports.export', ['type' => 'bookings'] + $period)" variant="secondary" icon="document-text">Download bookings (CSV)</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="from" class="block text-sm font-medium text-ink-900">From</label>
            <input id="from" name="from" type="date" value="{{ $period['from'] }}" max="{{ today()->toDateString() }}" class="form-control mt-2 w-44">
        </div>
        <div>
            <label for="to" class="block text-sm font-medium text-ink-900">To</label>
            <input id="to" name="to" type="date" value="{{ $period['to'] }}" class="form-control mt-2 w-44">
        </div>
        <x-ui.button size="sm" variant="secondary">Update</x-ui.button>
        @if ($errors->any())
            <p class="w-full text-sm font-medium text-red-700">{{ $errors->first() }}</p>
        @endif
    </form>

    <h2 class="mt-8 text-sm font-semibold tracking-wide text-slate-500 uppercase">Requests received in the period</h2>
    <div class="mt-3 grid gap-4 sm:grid-cols-2">
        <x-ui.stat label="Requests received" :value="number_format($totals['requests'])" icon="inbox" />
        <x-ui.stat label="Estimated participants" :value="number_format($totals['participants_estimated'])" icon="users" hint="As estimated on the requests" />
    </div>

    <h2 class="mt-8 text-sm font-semibold tracking-wide text-slate-500 uppercase">Activities held in the period</h2>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Activities completed" :value="number_format($totals['activities_completed'])" icon="check-circle" />
        <x-ui.stat label="People screened" :value="number_format($totals['people_screened'])" icon="eye" hint="From recorded outcomes" />
        <x-ui.stat label="Referrals made" :value="number_format($totals['referrals_made'])" icon="clipboard-check" />
        <x-ui.stat label="Average feedback" :value="$totals['average_rating'] === null ? '—' : $totals['average_rating'].' / 5'" icon="heart" :hint="$totals['feedback_count'].' '.\Illuminate\Support\Str::plural('response', $totals['feedback_count'])" />
    </div>

    <x-ui.card title="Requests received per month" class="mt-8">
        @if ($byMonth->sum() === 0)
            <p class="text-sm text-slate-500">No requests in this period.</p>
        @else
            <div class="flex h-48 items-end gap-1 sm:gap-2" role="img" aria-label="Requests received per month">
                @foreach ($byMonth as $month => $count)
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" title="{{ $month }}: {{ $count }}">
                        <span class="text-xs font-semibold tabular-nums text-ink-950">{{ $count ?: '' }}</span>
                        <div class="w-full rounded-t bg-brand-600" style="height: {{ round($count / $largestMonth * 100, 1) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-1 sm:gap-2" aria-hidden="true">
                @foreach ($byMonth as $month => $count)
                    {{-- One letter on phones (twelve labels do not fit), three letters from the sm breakpoint. --}}
                    <span class="min-w-0 flex-1 text-center text-[0.65rem] text-slate-500 sm:text-xs"><span class="sm:hidden">{{ \Illuminate\Support\Str::substr($month, 0, 1) }}</span><span class="hidden sm:inline">{{ \Illuminate\Support\Str::before($month, ' ') }}</span></span>
                @endforeach
            </div>
            <table class="sr-only">
                <caption>Requests received per month</caption>
                <tr><th scope="col">Month</th><th scope="col">Requests</th></tr>
                @foreach ($byMonth as $month => $count)
                    <tr><td>{{ $month }}</td><td>{{ $count }}</td></tr>
                @endforeach
            </table>
        @endif
    </x-ui.card>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="By current status">
            @include('admin.reports._bars', ['values' => $byStatus])
        </x-ui.card>
        <x-ui.card title="By request type">
            @include('admin.reports._bars', ['values' => $byType])
        </x-ui.card>
        <x-ui.card title="By service">
            @include('admin.reports._bars', ['values' => $byService])
        </x-ui.card>
    </div>

    <p class="mt-6 text-sm text-slate-500">
        The bookings export lists each request received in the period with its status, outcome and feedback rating. Contact email addresses and phone numbers are not included. Downloads are recorded in the audit log.
    </p>
</x-layouts.admin>
