@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'rows' => 4,
])

@php
    $id = $attributes->get('id', $name);
    $hintId = $hint ? $id.'-hint' : null;
    $errorId = $errors->has($name) ? $id.'-error' : null;
    $describedBy = trim($hintId.' '.$errorId) ?: null;
@endphp

<div>
    <x-form.label :for="$id" :required="(bool) $attributes->get('required')">{{ $label }}</x-form.label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($errorId) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-control mt-2', 'form-control-invalid' => $errorId]) }}
    >{{ old($name, $value) }}</textarea>

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-sm text-slate-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p id="{{ $errorId }}" class="mt-1.5 text-sm font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
