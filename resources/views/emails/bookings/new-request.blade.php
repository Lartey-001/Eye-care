<x-mail::message>
# New screening request for review

**@mdtext($booking->displayName())** has requested a screening. It is now **Pending Review**.

@include('emails.bookings.partials.summary', ['booking' => $booking])

@if ($booking->requester_notes)
**Notes from the requester**

<x-mail::panel>
@mdtext($booking->requester_notes)
</x-mail::panel>
@endif

<x-mail::button :url="$adminUrl">
Open in the admin portal
</x-mail::button>

{{ config('eyecare.company.name') }}
</x-mail::message>
