@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'errorBag' => 'default',
    // False when several forms on one page share field names and this form was not the one submitted.
    'useOld' => true,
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

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($currentValue !== null) value="{{ $currentValue }}" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($errorId) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-control mt-2', 'form-control-invalid' => $errorId]) }}
    >

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-sm text-slate-500">{{ $hint }}</p>
    @endif

    @if ($errorId)
        <p id="{{ $errorId }}" class="mt-1.5 text-sm font-medium text-red-700">{{ $bag->first($name) }}</p>
    @endif
</div>
