{{-- Horizontal bar list. $values: label => count. Bars are relative to the largest value. --}}
@php($largest = max(1, (int) $values->max()))

@if ($values->sum() === 0)
    <p class="text-sm text-slate-500">No requests in this period.</p>
@else
    <dl class="space-y-3">
        @foreach ($values as $label => $count)
            <div>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <dt class="truncate text-slate-700">{{ $label }}</dt>
                    <dd class="font-semibold tabular-nums text-ink-950">{{ number_format($count) }}</dd>
                </div>
                <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                    <div class="h-full rounded-full bg-brand-600" style="width: {{ round($count / $largest * 100, 1) }}%"></div>
                </div>
            </div>
        @endforeach
    </dl>
@endif
