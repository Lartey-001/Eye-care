@props([
    'name',
    'value',
    'label',
    'description' => null,
    'icon' => null,
    'checked' => false,
])

{{-- A radio button presented as a selectable card. The whole card is the label, so it is easy to tap. --}}
<label class="group relative flex cursor-pointer gap-3 rounded-xl border border-slate-300 bg-white p-4 shadow-xs transition hover:border-brand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50/60 has-[:checked]:ring-1 has-[:checked]:ring-brand-600 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600">
    <input
        type="radio"
        name="{{ $name }}"
        value="{{ $value }}"
        data-label="{{ $label }}"
        @checked($checked)
        {{ $attributes->class(['sr-only']) }}
    >
    @if ($icon)
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 transition group-has-[:checked]:bg-brand-700 group-has-[:checked]:text-white">
            <x-ui.icon :name="$icon" class="size-5" />
        </span>
    @endif
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-semibold text-ink-950">{{ $label }}</span>
        @if ($description)
            <span class="mt-0.5 block text-sm leading-6 text-slate-600">{{ $description }}</span>
        @endif
    </span>
    <x-ui.icon name="check-circle" class="size-5 text-brand-700 opacity-0 transition group-has-[:checked]:opacity-100" />
</label>
