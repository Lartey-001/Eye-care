<x-mail::table>
| | |
|:--|:--|
| Reference | **{{ $booking->reference }}** |
| Request for | {{ $booking->request_type->label().($booking->organisation_name ? ' — '.$booking->organisation_name : '') }} |
| Service | {{ $booking->service->name }} |
| Preferred date | {{ $booking->preferred_date->format('l j F Y') }} |
@if ($booking->alternative_date)
| Alternative date | {{ $booking->alternative_date->format('l j F Y') }} |
@endif
| Location | @mdtext($booking->location) |
| Participants (estimate) | {{ number_format($booking->estimated_participants) }} |
| Contact | @mdtext($booking->contact_name), @mdtext($booking->contact_phone) |
</x-mail::table>
