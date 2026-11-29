<x-mail::message>
# Thank you

Hello @mdtext($booking->contact_name),

@if (filled($intro ?? null))
{{ $intro }}
@else
Thank you for working with us on the {{ $booking->service->name }} activity (reference **{{ $booking->reference }}**). The screening has now been marked as completed.
@endif

Anyone who was advised to seek further eye care should follow up with an eye-care professional as recommended on the day.

## How did it go?

Your feedback helps us improve. It takes less than a minute. The link is valid for {{ $feedbackDays }} days.

<x-mail::button :url="$feedbackUrl">
Share your feedback
</x-mail::button>

We would be glad to help again whenever you need us.

{{ config('eyecare.company.name') }}<br>
{{ config('eyecare.company.phone') }} · {{ config('eyecare.company.email') }}
</x-mail::message>
