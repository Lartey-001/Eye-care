@props([
    'title',
    'area',
    'navigation' => [],
])

{{--
    Authenticated application shell shared by the client portal and the administration portal.
    $navigation: list of ['label', 'route', 'icon', 'active' => route-name pattern].
--}}
@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<x-layouts.base :title="$title" body-class="bg-slate-50">
    <div data-module="sidebar" class="min-h-screen lg:flex">
        {{-- Sidebar: static list without JavaScript; off-canvas drawer below lg with JavaScript. --}}
        <div class="app-sidebar lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-72">
            <div data-sidebar-close class="app-sidebar-backdrop fixed inset-0 bg-ink-950/50 backdrop-blur-[1px]" aria-hidden="true"></div>

            <nav aria-label="{{ $area }}" class="relative flex w-full max-w-xs flex-col border-r border-slate-200 bg-white lg:max-w-none">
                <div class="flex h-16 items-center justify-between gap-3 px-5">
                    <x-ui.logo :href="route('dashboard')" />
                    <button type="button" data-sidebar-close class="hidden rounded-lg p-2 text-slate-500 hover:bg-slate-100 max-lg:js:inline-flex">
                        <span class="sr-only">{{ __('Close navigation') }}</span>
                        <x-ui.icon name="x-mark" />
                    </button>
                </div>

                <div class="px-5 pb-2">
                    <x-ui.badge tone="brand">{{ $area }}</x-ui.badge>
                </div>

                <ul role="list" class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    @foreach ($navigation as $item)
                        @php($active = request()->routeIs(...(array) ($item['active'] ?? $item['route'])))
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($active) aria-current="page" @endif
                                @class([
                                    'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                                    'bg-brand-50 text-brand-800' => $active,
                                    'text-slate-700 hover:bg-slate-100 hover:text-ink-950' => ! $active,
                                ])
                            >
                                <x-ui.icon :name="$item['icon']" @class(['size-5', 'text-brand-700' => $active, 'text-slate-400 group-hover:text-slate-600' => ! $active]) />
                                <span class="flex-1">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="rounded-full bg-brand-700 px-2 py-0.5 text-xs font-semibold text-white tabular-nums">
                                        {{ $item['badge'] }}<span class="sr-only"> unread</span>
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="border-t border-slate-200 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-ink-900 text-xs font-semibold text-white" aria-hidden="true">{{ $initials }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-ink-950">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <x-ui.button variant="ghost" size="sm" icon="logout" block class="justify-start">{{ __('Sign out') }}</x-ui.button>
                    </form>
                </div>
            </nav>
        </div>

        <div class="flex min-w-0 flex-1 flex-col lg:pl-72">
            {{-- Top bar (small screens): menu button and brand. --}}
            <header class="sticky top-0 z-30 hidden h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur max-lg:js:flex">
                <button type="button" data-sidebar-open aria-expanded="false" class="-ml-1 rounded-lg p-2 text-slate-600 hover:bg-slate-100">
                    <span class="sr-only">{{ __('Open navigation') }}</span>
                    <x-ui.icon name="bars" class="size-6" />
                </button>
                <x-ui.logo :href="route('dashboard')" />
            </header>

            <main id="main-content" class="flex-1">
                <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
                    <x-ui.flash class="mb-6" />
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</x-layouts.base>
