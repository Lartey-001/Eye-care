<x-mail::message>
# Thank you, @mdtext($booking->contact_name)

@if (filled($intro ?? null))
{{ $intro }}
@else
We have received your eye-screening request. Your booking reference is **{{ $booking->reference }}**. Please quote it whenever you contact us about this request.
@endif

@if ($verificationUrl)
## Please confirm your email address

To send your request to our team for review, confirm that this email address belongs to you. The link is valid for {{ $expiresInDays }} days.

<x-mail::button :url="$verificationUrl">
Confirm my email address
</x-mail::button>
@endif

@include('emails.bookings.partials.summary', ['booking' => $booking])

**What happens next?** A request is not yet a confirmed booking. Our team will review it, check availability and then confirm it or propose an alternative. We will email you at each step.

<x-mail::button :url="$trackingUrl" color="success">
Track your request
</x-mail::button>

If you did not make this request, you can ignore this email.

{{ config('eyecare.company.name') }}<br>
{{ config('eyecare.company.phone') }} · {{ config('eyecare.company.email') }}
</x-mail::message>
