@props([
    'name' => 'image',
    'label' => 'Gambar',
    'currentUrl' => null,
    'currentAlt' => 'Gambar saat ini',
    'help' => 'Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.',
    'required' => false,
    'accept' => 'image/jpeg,image/png,image/webp',
    'currentClass' => 'object-cover',
])

@php
    $inputId = $attributes->get('id', $name);
@endphp

<div class="space-y-4" x-data="{ preview: null, fileName: '' }">
    @if ($currentUrl)
        <div>
            <p class="mb-2 text-xs font-medium text-muted">Gambar saat ini</p>
            <img src="{{ $currentUrl }}" alt="{{ $currentAlt }}" class="h-44 w-full max-w-sm rounded-xl border border-line bg-white {{ $currentClass }}">
        </div>
    @endif

    <div>
        <label for="{{ $inputId }}" class="form-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="file"
            accept="{{ $accept }}"
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'block w-full cursor-pointer rounded-lg border border-line bg-surface text-sm text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100 '.($errors->has($name) ? 'form-input-error' : '')]) }}
            @change="
                const file = $event.target.files[0];
                if (file) {
                    preview = URL.createObjectURL(file);
                    fileName = file.name;
                } else {
                    preview = null;
                    fileName = '';
                }
            "
        >
        <p class="form-help">{{ $help }}</p>
        @error($name)
            <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
        @enderror
    </div>

    <div x-show="preview" x-cloak>
        <p class="mb-2 text-xs font-medium text-muted">Pratinjau gambar baru</p>
        <img :src="preview" :alt="'Pratinjau ' + fileName" class="h-44 w-full max-w-sm rounded-xl border border-line object-cover">
    </div>
</div>
