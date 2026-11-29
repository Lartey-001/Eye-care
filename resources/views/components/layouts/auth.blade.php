@props([
    'title',
    'description' => null,
])

<x-layouts.base :title="$title" body-class="bg-gradient-to-b from-brand-50/70 via-slate-50 to-slate-50">
    <main id="main-content" class="flex min-h-screen flex-col items-center justify-center px-4 py-12 sm:px-6">
        <x-ui.logo class="mb-8" />

        <div class="w-full max-w-md rounded-2xl bg-white p-7 shadow-raised ring-1 ring-slate-200/80 sm:p-10">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>

            @if ($description)
                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p>
            @endif

            <div class="mt-8">
                {{ $slot }}
            </div>
        </div>

        @isset($footer)
            <p class="mt-6 text-center text-sm text-slate-600">{{ $footer }}</p>
        @endisset
    </main>
</x-layouts.base>
