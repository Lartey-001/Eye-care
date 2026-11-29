@props([
    'code',
    'title',
    'message',
])

{{-- Minimal error page: no database, session or authentication lookups, so it renders even when those fail. --}}
<x-layouts.base :title="$title" body-class="bg-gradient-to-b from-brand-50/70 via-slate-50 to-slate-50">
    <main id="main-content" class="flex min-h-screen flex-col items-center justify-center px-4 py-16 text-center">
        <x-ui.logo :href="url('/')" />
        <p class="mt-12 text-sm font-semibold tracking-wide text-brand-700">Error {{ $code }}</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">{{ $title }}</h1>
        <p class="mt-4 max-w-md text-base leading-7 text-slate-600">{{ $message }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-ui.button :href="url('/')" icon="home">Back to the home page</x-ui.button>
            {{ $actions ?? '' }}
        </div>
    </main>
</x-layouts.base>
