@props([
    'size' => 'md',
    'variant' => 'primary',
    'block' => false,
    'label' => 'Request a screening',
])

{{--
    Primary call to action. Points to the booking form once it exists (route "booking.create", Phase 3);
    until then it opens the contact form with "Request a screening" preselected.
--}}
@php
    $href = Route::has('booking.create')
        ? route('booking.create')
        : route('contact', ['subject' => \App\Enums\ContactSubject::ScreeningRequest->value]);
@endphp

<x-ui.button :href="$href" :size="$size" :variant="$variant" :block="$block" {{ $attributes }}>{{ $label }}</x-ui.button>
