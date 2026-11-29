@props([
    'title' => null,
    'description' => null,
    // False for pages reached through private links (tokens or signatures in the URL): noindex, no canonical URL.
    'indexable' => true,
])

@php
    $navigation = [
        ['label' => 'Services', 'route' => 'services'],
        ['label' => 'Who we serve', 'route' => 'who-we-serve'],
        ['label' => 'How it works', 'route' => 'how-it-works'],
        ['label' => 'Gallery', 'route' => 'gallery'],
        ['label' => 'About', 'route' => 'about'],
        ['label' => 'Contact', 'route' => 'contact'],
    ];
    $company = config('eyecare.company');
@endphp

<x-layouts.base
    :title="$title"
    :description="$description ?? $company['tagline']"
    :indexable="$indexable"
    body-class="bg-white"
>
    <header data-module="site-nav" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/80">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-[4.5rem] lg:px-8">
            <x-ui.logo :href="route('home')" />

            <nav aria-label="Main" class="hidden lg:block">
                <ul role="list" class="flex items-center gap-1">
                    @foreach ($navigation as $item)
                        @php($active = request()->routeIs($item['route']))
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    'text-brand-800 bg-brand-50' => $active,
                                    'text-slate-700 hover:bg-slate-100 hover:text-ink-950' => ! $active,
                                ])
                            >{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 sm:inline-flex">My account</a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 sm:inline-flex">Sign in</a>
                @endauth

                {{-- Wrapped: the button component sets its own display, which would override "hidden". --}}
                <div class="hidden sm:block">
                    <x-site.request-button size="sm" />
                </div>

                <button
                    type="button"
                    data-nav-toggle
                    aria-controls="mobile-navigation"
                    aria-expanded="false"
                    class="hidden rounded-lg p-2 text-slate-700 hover:bg-slate-100 max-lg:js:inline-flex"
                >
                    <span class="sr-only">Menu</span>
                    <x-ui.icon name="bars" class="size-6" data-icon-open />
                    <x-ui.icon name="x-mark" class="hidden size-6" data-icon-close />
                </button>
            </div>
        </div>

        {{-- Small screens: always visible without JavaScript; a toggled panel with JavaScript. --}}
        <nav id="mobile-navigation" aria-label="Main" data-nav-panel class="site-nav-panel border-t border-slate-200 bg-white lg:hidden">
            <ul role="list" class="mx-auto max-w-7xl space-y-1 px-4 py-4 sm:px-6">
                @foreach ($navigation as $item)
                    @php($active = request()->routeIs($item['route']))
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($active) aria-current="page" @endif
                            @class([
                                'block rounded-lg px-3 py-2.5 text-base font-medium',
                                'bg-brand-50 text-brand-800' => $active,
                                'text-slate-800 hover:bg-slate-100' => ! $active,
                            ])
                        >{{ $item['label'] }}</a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ route('tracking.show') }}" @class([
                        'block rounded-lg px-3 py-2.5 text-base font-medium',
                        'bg-brand-50 text-brand-800' => request()->routeIs('tracking.*'),
                        'text-slate-800 hover:bg-slate-100' => ! request()->routeIs('tracking.*'),
                    ])>Track a request</a>
                </li>
                <li class="flex flex-col gap-2 border-t border-slate-200 pt-4 sm:hidden">
                    <x-site.request-button block />
                    @auth
                        <x-ui.button :href="route('dashboard')" variant="secondary" block>My account</x-ui.button>
                    @else
                        <x-ui.button :href="route('login')" variant="secondary" block>Sign in</x-ui.button>
                    @endauth
                </li>
            </ul>
        </nav>
    </header>

    <main id="main-content">
        {{ $slot }}
    </main>

    <footer class="bg-ink-950 text-ink-200">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-2">
                    <x-ui.logo :href="route('home')" tone="light" />
                    <p class="mt-4 max-w-md text-sm leading-6 text-ink-300">{{ $company['tagline'] }}</p>
                    <div class="mt-6">
                        <x-site.request-button />
                    </div>
                </div>

                {{-- Footer links are at least 36 px tall so they are comfortable to tap (Phase 6.3). --}}
                <nav aria-labelledby="footer-explore">
                    <h2 id="footer-explore" class="text-sm font-semibold text-white">Explore</h2>
                    <ul role="list" class="mt-3 text-sm">
                        @foreach ($navigation as $item)
                            <li><a href="{{ route($item['route']) }}" class="inline-flex min-h-9 items-center hover:text-white">{{ $item['label'] }}</a></li>
                        @endforeach
                        <li><a href="{{ route('tracking.show') }}" class="inline-flex min-h-9 items-center hover:text-white">Track a request</a></li>
                    </ul>
                </nav>

                <div>
                    <h2 class="text-sm font-semibold text-white">Contact</h2>
                    <ul role="list" class="mt-3 space-y-1 text-sm">
                        <li class="flex items-center gap-2.5">
                            <x-ui.icon name="envelope" class="size-4 shrink-0 text-brand-300" />
                            <a href="mailto:{{ $company['email'] }}" class="inline-flex min-h-9 items-center break-all hover:text-white">{{ $company['email'] }}</a>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <x-ui.icon name="phone" class="size-4 shrink-0 text-brand-300" />
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $company['phone']) }}" class="inline-flex min-h-9 items-center hover:text-white">{{ $company['phone'] }}</a>
                        </li>
                        <li class="flex gap-2.5 py-2">
                            <x-ui.icon name="map-pin" class="mt-0.5 size-4 text-brand-300" />
                            <span>{{ $company['address'] }}</span>
                        </li>
                        <li class="flex gap-2.5 py-2">
                            <x-ui.icon name="clock" class="mt-0.5 size-4 text-brand-300" />
                            <span>{{ $company['hours'] }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-col gap-3 border-t border-white/10 pt-6 text-sm text-ink-300 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} {{ $company['name'] }}. All rights reserved.</p>
                <nav aria-label="Legal">
                    <ul role="list" class="flex flex-wrap gap-x-5">
                        <li><a href="{{ route('privacy') }}" class="inline-flex min-h-9 items-center hover:text-white">Privacy policy</a></li>
                        <li><a href="{{ route('terms') }}" class="inline-flex min-h-9 items-center hover:text-white">Terms of use</a></li>
                        @guest
                            <li><a href="{{ route('login') }}" class="inline-flex min-h-9 items-center hover:text-white">Sign in</a></li>
                        @endguest
                    </ul>
                </nav>
            </div>
        </div>
    </footer>
</x-layouts.base>
