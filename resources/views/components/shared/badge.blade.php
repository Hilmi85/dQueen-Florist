@props(['variant' => 'neutral', 'icon' => null])

@php
    $variants = [
        'neutral' => 'bg-primary-50 text-primary-800 ring-primary-200',
        'primary' => 'bg-primary-600 text-white ring-primary-600',
        'success' => 'bg-green-50 text-green-700 ring-green-200',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'danger' => 'bg-red-50 text-red-700 ring-red-200',
        'info' => 'bg-blue-50 text-blue-700 ring-blue-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset '.($variants[$variant] ?? $variants['neutral'])]) }}>
    @if ($icon)
        <x-icon :name="$icon" :size="13" />
    @endif
    {{ $slot }}
</span>
