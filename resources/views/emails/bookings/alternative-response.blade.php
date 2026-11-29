<x-mail::message>
# {{ $accepted ? 'Proposed alternative accepted' : 'Proposed alternative declined' }}

**{{ $booking->displayName() }}** has {{ $accepted ? 'accepted' : 'declined' }} the alternative proposed for request **{{ $booking->reference }}** ({{ $alternative->proposed_date->format('l j F Y') }}).

@if ($accepted)
The booking is now **Confirmed**. Assign staff and finalise the schedule.
@else
The booking is back in **Pending Review**.
@if ($alternative->response_note)

<x-mail::panel>
**Their comment:** @mdtext($alternative->response_note)
</x-mail::panel>
@endif
@endif

<x-mail::button :url="$adminUrl">
Open in the admin portal
</x-mail::button>

{{ config('eyecare.company.name') }}
</x-mail::message>
