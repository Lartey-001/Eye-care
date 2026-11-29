{{--
    Status history of a booking (§4.3 "status timeline").
    $histories: BookingStatusHistory collection (oldest first). $showActor: include who made each change (staff views only).
--}}
@php($showActor = $showActor ?? false)

@if ($histories->isEmpty())
    <p class="text-sm text-slate-500">No status changes recorded yet.</p>
@else
    <ol role="list" class="space-y-6">
        @foreach ($histories as $history)
            <li class="relative flex gap-4">
                @unless ($loop->last)
                    <span aria-hidden="true" class="absolute top-8 left-4 -ml-px h-[calc(100%-0.5rem)] w-0.5 bg-slate-200"></span>
                @endunless
                <span @class([
                    'relative flex size-8 shrink-0 items-center justify-center rounded-full ring-4 ring-white',
                    'bg-brand-700 text-white' => $loop->last,
                    'bg-slate-100 text-slate-500' => ! $loop->last,
                ])>
                    <x-ui.icon :name="$loop->first ? 'clipboard-check' : 'check-circle'" class="size-4" />
                </span>
                <div class="min-w-0 pt-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.status-badge :status="$history->to_status" />
                        <time datetime="{{ $history->created_at->toIso8601String() }}" class="text-xs text-slate-500">{{ $history->created_at->format('j M Y, H:i') }}</time>
                    </div>
                    <p class="mt-1.5 text-sm text-slate-700">
                        @if ($history->from_status === null)
                            Request received.
                        @else
                            Changed from {{ $history->from_status->label() }} to {{ $history->to_status->label() }}.
                        @endif
                        @if ($showActor)
                            <span class="text-slate-500">By {{ $history->changedBy?->name ?? $history->actor_type->label() }}.</span>
                        @endif
                    </p>
                    @if ($history->reason)
                        <p class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700 ring-1 ring-slate-200">Reason: {{ $history->reason }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
