<x-mail::message>
# We have proposed an alternative

Hello @mdtext($booking->contact_name),

@if (filled($intro ?? null))
{{ $intro }}
@else
We are not able to arrange your screening exactly as requested, so we would like to propose the following instead:
@endif

<x-mail::table>
| | |
|:--|:--|
| Reference | **{{ $booking->reference }}** |
| Service | {{ $booking->service->name }} |
| Proposed date | **{{ $alternative->proposed_date->format('l j F Y') }}** |
@if ($alternative->timeRange())
| Time | {{ $alternative->timeRange() }} |
@endif
| Venue | @mdtext($alternative->venue ?? $booking->location) |
</x-mail::table>

@if ($alternative->message)
<x-mail::panel>
{{ $alternative->message }}
</x-mail::panel>
@endif

Please let us know whether this works for you. The link is valid for {{ $validForDays }} days.

<x-mail::button :url="$responseUrl">
Accept or decline
</x-mail::button>

If you decline, we will review your request again and be in touch.

{{ config('eyecare.company.name') }}<br>
{{ config('eyecare.company.phone') }} · {{ config('eyecare.company.email') }}
</x-mail::message>
