@props([
    'name',
    'label',
    'value' => '1',
    'checked' => false,
    'description' => null,
    // False when several forms on one page share field names and this form was not the one submitted.
    'useOld' => true,
])

@php
    $id = $attributes->get('id', $name);
    $errorId = $useOld && $errors->has($name) ? $id.'-error' : null;
@endphp

<div>
    <div class="flex gap-3">
        <div class="flex h-6 items-center">
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="checkbox"
                value="{{ $value }}"
                @checked($useOld ? old($name, $checked) : $checked)
                @if ($errorId) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                {{ $attributes->except('id')->class(['size-4 rounded border-slate-300 accent-brand-700']) }}
            >
        </div>
        <div class="text-sm leading-6">
            <label for="{{ $id }}" class="font-medium text-ink-900">{{ $label }}</label>
            @if ($description)
                <p class="text-slate-600">{{ $description }}</p>
            @endif
        </div>
    </div>

    @if ($errorId)
        <p id="{{ $errorId }}" class="mt-1.5 text-sm font-medium text-red-700">{{ $errors->first($name) }}</p>
    @endif
</div>
