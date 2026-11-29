<x-mail::table>
| | |
|:--|:--|
| Reference | **{{ $booking->reference }}** |
| Service | {{ $booking->service->name }} |
@if ($booking->scheduled_date)
| Date | {{ $booking->scheduled_date->format('l j F Y') }} |
@endif
@if ($booking->timeRange())
| Time | {{ $booking->timeRange() }} |
@endif
| Venue | @mdtext($booking->venue ?? $booking->location) |
| Participants (estimate) | {{ number_format($booking->estimated_participants) }} |
</x-mail::table>
