@props([
    'title',
])

{{-- Client portal layout (§4.3). --}}
@php
    $unread = auth()->user()->unreadNotifications()->count();

    $navigation = [
        ['label' => __('Overview'), 'route' => 'client.dashboard', 'icon' => 'home'],
        ['label' => __('My bookings'), 'route' => 'client.bookings.index', 'active' => 'client.bookings.*', 'icon' => 'calendar'],
        ['label' => __('Notifications'), 'route' => 'client.notifications.index', 'icon' => 'inbox', 'badge' => $unread > 0 ? $unread : null],
        ['label' => __('Profile'), 'route' => 'client.profile.edit', 'icon' => 'user-circle'],
    ];
@endphp

<x-layouts.app :title="$title" :area="__('Client portal')" :navigation="$navigation">
    {{ $slot }}
</x-layouts.app>
