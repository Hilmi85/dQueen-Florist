@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'iconOnly' => false,
])

@php
    $variants = [
        'primary' => 'bg-primary-600 text-white shadow-xs hover:bg-primary-700 focus-visible:outline-primary-600',
        'secondary' => 'bg-secondary-600 text-white shadow-xs hover:bg-secondary-700 focus-visible:outline-secondary-600',
        'outline' => 'border border-line bg-surface text-ink hover:border-primary-200 hover:bg-primary-50 focus-visible:outline-primary-500',
        'ghost' => 'text-ink hover:bg-primary-50 focus-visible:outline-primary-500',
        'danger' => 'bg-danger text-white shadow-xs hover:bg-red-800 focus-visible:outline-danger',
        'danger-outline' => 'border border-danger/30 bg-surface text-danger hover:bg-red-50 focus-visible:outline-danger',
    ];

    $sizes = [
        'sm' => 'gap-1.5 px-3 py-1.5 text-xs',
        'md' => 'gap-2 px-4 py-2.5 text-sm',
        'lg' => 'gap-2 px-5 py-3 text-sm',
    ];

    $iconSizes = [
        'sm' => 'p-2',
        'md' => 'p-2.5',
        'lg' => 'p-3',
    ];

    $iconPixels = ['sm' => 16, 'md' => 18, 'lg' => 20];

    $classes = 'inline-flex items-center justify-center rounded-lg font-semibold transition duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '
        .($iconOnly ? ($iconSizes[$size] ?? $iconSizes['md']) : ($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon && $iconPosition === 'left')
            <x-icon :name="$icon" :size="$iconPixels[$size] ?? 18" />
        @endif
        @if (! $iconOnly)
            <span>{{ $slot }}</span>
        @endif
        @if ($icon && $iconPosition === 'right')
            <x-icon :name="$icon" :size="$iconPixels[$size] ?? 18" />
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon && $iconPosition === 'left')
            <x-icon :name="$icon" :size="$iconPixels[$size] ?? 18" />
        @endif
        @if (! $iconOnly)
            <span>{{ $slot }}</span>
        @endif
        @if ($icon && $iconPosition === 'right')
            <x-icon :name="$icon" :size="$iconPixels[$size] ?? 18" />
        @endif
    </button>
@endif
