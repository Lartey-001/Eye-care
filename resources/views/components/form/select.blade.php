@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'useOld' => true,
])

@php
    $id = $attributes->get('id', $name);
    $hintId = $hint ? $id.'-hint' : null;
    $errorId = $useOld && $errors->has($name) ? $id.'-error' : null;
    $describedBy = trim($hintId.' '.$errorId) ?: null;
    $selected = (string) ($useOld ? old($name, $value) : $value);
@endphp

<div>
    <x-form.label :for="$id" :required="(bool) $attributes->get('required')">{{ $label }}</x-form.label>

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($errorId) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-control mt-2 pr-10', 'form-control-invalid' => $errorId]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-sm text-slate-500">{{ $hint }}</p>
    @endif

    @if ($errorId)
        <p id="{{ $errorId }}" class="mt-1.5 text-sm font-medium text-red-700">{{ $errors->first($name) }}</p>
    @endif
</div>
