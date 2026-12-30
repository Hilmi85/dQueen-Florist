@props([
    'name',
    'label' => null,
    'value' => null,
    'help' => null,
    'required' => false,
    'rows' => 4,
])

@php
    $inputId = $attributes->get('id', $name);
    $hasError = $errors->has($name);
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'form-input '.($hasError ? 'form-input-error' : '')]) }}
    >{{ old($name, $value) }}</textarea>

    @if ($help)
        <p class="form-help">{{ $help }}</p>
    @endif

    @error($name)
        <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
    @enderror
</div>
