@props([
    'title' => null,
    'description' => null,
    'indexable' => false,
    'bodyClass' => '',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @unless ($indexable)
            <meta name="robots" content="noindex, nofollow">
        @endunless
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif

        @php($companyName = config('eyecare.company.name'))
        @php($pageTitle = $title ? $title.' · '.$companyName : $companyName)
        <title>{{ $pageTitle }}</title>

        @if ($indexable)
            <link rel="canonical" href="{{ url()->current() }}">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="{{ $companyName }}">
            <meta property="og:title" content="{{ $pageTitle }}">
            <meta property="og:url" content="{{ url()->current() }}">
            @if ($description)
                <meta property="og:description" content="{{ $description }}">
            @endif
        @endif
        <meta name="theme-color" content="#102b46">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <script>document.documentElement.classList.add('js');</script>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{ $head ?? '' }}
    </head>
    <body class="{{ trim('min-h-full '.$bodyClass) }}">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-brand-800 focus:shadow-raised">
            {{ __('Skip to main content') }}
        </a>

        {{ $slot }}
    </body>
</html>
