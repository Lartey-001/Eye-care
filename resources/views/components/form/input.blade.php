@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'errorBag' => 'default',
    // False when several forms on one page share field names and this form was not the one submitted.
    'useOld' => true,
    // Password fields only: adds a Show/Hide password button (resources/js/modules/password-toggle.js).
    'revealable' => false,
])

@php
    $id = $attributes->get('id', $name);
    $bag = $errors->getBag($errorBag);
    $hintId = $hint ? $id.'-hint' : null;
    $errorId = $useOld && $bag->has($name) ? $id.'-error' : null;
    $describedBy = trim($hintId.' '.$errorId) ?: null;
    $required = (bool) $attributes->get('required');

    // Never send a password back to the browser, even after a validation error.
    $currentValue = $type === 'password' ? null : ($useOld ? old($name, $value) : $value);
@endphp

<div>
    <x-form.label :for="$id" :required="$required">{{ $label }}</x-form.label>

    @if ($revealable && $type === 'password')
        {{-- The button is shown only when JavaScript runs (js: variant), so it is never a dead control. --}}
        <div class="relative mt-2" data-module="password-toggle">
            <input
                id="{{ $id }}"
                name="{{ $name }}"
                type="password"
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if ($errorId) aria-invalid="true" @endif
                {{ $attributes->except('id')->class(['form-control js:pr-11', 'form-control-invalid' => $errorId]) }}
            >
            <button
                type="button"
                data-password-toggle
                aria-controls="{{ $id }}"
                aria-pressed="false"
                aria-label="Show password"
                class="absolute inset-y-0 right-0 hidden w-11 items-center justify-center rounded-r-lg text-slate-500 hover:text-ink-950 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600 js:flex"
            >
                <x-ui.icon name="eye" class="size-5" data-password-icon="show" />
                <x-ui.icon name="eye-slash" class="hidden size-5" data-password-icon="hide" />
            </button>
        </div>
    @else
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($currentValue !== null) value="{{ $currentValue }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($errorId) aria-invalid="true" @endif
            {{ $attributes->except('id')->class(['form-control mt-2', 'form-control-invalid' => $errorId]) }}
        >
    @endif

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-sm text-slate-500">{{ $hint }}</p>
    @endif

    @if ($errorId)
        <p id="{{ $errorId }}" class="mt-1.5 text-sm font-medium text-red-700">{{ $bag->first($name) }}</p>
    @endif
</div>
