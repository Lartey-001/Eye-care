@props([
    'title',
])

{{-- Administration portal layout. Navigation items are added as each module is delivered. --}}
@php
    $navigation = [
        ['label' => __('Dashboard'), 'route' => 'admin.dashboard', 'icon' => 'home'],
        ['label' => __('Bookings'), 'route' => 'admin.bookings.index', 'active' => 'admin.bookings.*', 'icon' => 'inbox'],
        ['label' => __('Calendar'), 'route' => 'admin.calendar', 'icon' => 'calendar'],
        ['label' => __('Clients'), 'route' => 'admin.clients.index', 'active' => 'admin.clients.*', 'icon' => 'user-group'],
        ['label' => __('Organisations'), 'route' => 'admin.organisations.index', 'active' => 'admin.organisations.*', 'icon' => 'building-office'],
        ['label' => __('Reports'), 'route' => 'admin.reports.index', 'icon' => 'chart'],
        ['label' => __('Staff'), 'route' => 'admin.staff.index', 'active' => 'admin.staff.*', 'icon' => 'users'],
        ['label' => __('Services'), 'route' => 'admin.services.index', 'active' => 'admin.services.*', 'icon' => 'clipboard-check'],
        ['label' => __('Gallery'), 'route' => 'admin.gallery.index', 'active' => ['admin.gallery.*', 'admin.consent.*'], 'icon' => 'photo'],
        ['label' => __('Emails'), 'route' => 'admin.email-templates.index', 'active' => ['admin.email-templates.*', 'admin.email-log.*'], 'icon' => 'envelope'],
        ['label' => __('Settings'), 'route' => 'admin.settings.edit', 'icon' => 'key'],
        ['label' => __('Audit log'), 'route' => 'admin.audit.index', 'icon' => 'document-text'],
        ['label' => __('Account security'), 'route' => 'admin.security.show', 'icon' => 'shield-check'],
    ];
@endphp

<x-layouts.app :title="$title" :area="__('Administration')" :navigation="$navigation">
    {{ $slot }}
</x-layouts.app>
