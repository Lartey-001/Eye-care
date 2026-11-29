@props([
    'status',
])

@php($status = $status instanceof \App\Enums\BookingStatus ? $status : \App\Enums\BookingStatus::from($status))

<x-ui.badge :tone="$status->tone()" {{ $attributes }}>{{ $status->label() }}</x-ui.badge>
