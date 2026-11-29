<x-mail::message>
# {{ $forStaff ? 'Upcoming assignment' : 'Your screening is coming up' }}

Hello @mdtext($forStaff ? $staffName : $booking->contact_name),

@if ($forStaff)
This is a reminder that you are assigned to the following screening activity for **@mdtext($booking->displayName())**.
@else
@if (filled($intro ?? null))
{{ $intro }}
@else
This is a reminder of your upcoming eye-screening activity.
@endif
@endif

@include('emails.bookings.partials.schedule', ['booking' => $booking])

@if ($forStaff)
**Contact on the day:** @mdtext($booking->contact_name), @mdtext($booking->contact_phone)

@if ($booking->requester_notes)
<x-mail::panel>
**Notes from the requester:** @mdtext($booking->requester_notes)
</x-mail::panel>
@endif
@else
If anything has changed, please contact us as soon as possible, quoting your reference **{{ $booking->reference }}**.
@endif

{{ config('eyecare.company.name') }}<br>
{{ config('eyecare.company.phone') }} · {{ config('eyecare.company.email') }}
</x-mail::message>
