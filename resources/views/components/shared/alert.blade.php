@props(['variant' => 'info', 'title' => null, 'dismissible' => false])

@php
    $styles = [
        'success' => 'border-green-200 bg-green-50 text-green-800',
        'danger' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'info' => 'border-blue-200 bg-blue-50 text-blue-800',
    ];

    $icons = [
        'success' => 'circle-check',
        'danger' => 'circle-x',
        'warning' => 'triangle-alert',
        'info' => 'info',
    ];

    $iconColors = [
        'success' => 'text-success',
        'danger' => 'text-danger',
        'warning' => 'text-warning',
        'info' => 'text-info',
    ];
@endphp

<div
    @if ($dismissible) x-data="{ show: true }" x-show="show" x-cloak @endif
    role="{{ $variant === 'danger' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm '.($styles[$variant] ?? $styles['info'])]) }}
>
    <x-icon :name="$icons[$variant] ?? $icons['info']" :size="18" class="mt-0.5 {{ $iconColors[$variant] ?? $iconColors['info'] }}" />
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" @click="show = false" class="-mr-1 rounded-md p-1 opacity-70 transition hover:bg-black/5 hover:opacity-100" aria-label="Tutup notifikasi">
            <x-icon name="x" :size="16" />
        </button>
    @endif
</div>
