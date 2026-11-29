@props([
    'for' => null,
    'required' => false,
])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->class(['block text-sm font-medium text-ink-900']) }}>
    {{ $slot }}
    @if ($required)
        <span class="text-red-700" aria-hidden="true">*</span>
    @endif
</label>
