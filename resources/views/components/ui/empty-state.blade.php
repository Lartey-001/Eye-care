@props([
    'title',
    'description' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->class(['flex flex-col items-center px-6 py-12 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
        <x-ui.icon :name="$icon" class="size-6" />
    </span>
    <h3 class="mt-4 text-base font-semibold">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 max-w-sm text-sm leading-6 text-slate-600">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
