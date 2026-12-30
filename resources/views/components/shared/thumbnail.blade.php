@props([
    'src' => null,
    'alt' => '',
    'icon' => 'image',
    'size' => 'size-12',
])

<span {{ $attributes->merge(['class' => 'flex '.$size.' shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-primary-50 text-primary-500']) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" class="size-full object-cover" loading="lazy">
    @else
        <x-icon :name="$icon" :size="20" />
    @endif
</span>
