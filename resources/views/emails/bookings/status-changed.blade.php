<x-mail::message>
# {{ $detailsUpdated ? 'Your screening details have been updated' : 'Your request is now '.$status->label() }}

Hello @mdtext($booking->contact_name),

@if (filled($intro ?? null))
{{ $intro }}
@else
{{ $detailsUpdated ? 'We have updated the arrangements for your screening. The latest details are below.' : $status->requesterMessage() }}
@endif

@if ($reason)
<x-mail::panel>
**Reason:** {{ $reason }}
</x-mail::panel>
@endif

@include('emails.bookings.partials.schedule', ['booking' => $booking])

@if (in_array($status, [\App\Enums\BookingStatus::Scheduled], true) && $booking->staff->isNotEmpty())
Our team for the day: {{ $booking->staff->pluck('name')->join(', ', ' and ') }}.
@endif

<x-mail::button :url="$trackingUrl">
Track your request
</x-mail::button>

If you have any questions, reply to this email or contact us, quoting your reference **{{ $booking->reference }}**.

{{ config('eyecare.company.name') }}<br>
{{ config('eyecare.company.phone') }} · {{ config('eyecare.company.email') }}
</x-mail::message>
