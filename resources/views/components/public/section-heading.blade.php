@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'href' => null,
    'linkLabel' => 'Lihat semua',
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div>
        @if ($eyebrow)
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-primary-600">{{ $eyebrow }}</p>
        @endif
        <h2 class="mt-1 font-display text-2xl font-semibold text-primary-900 sm:text-3xl">{{ $title }}</h2>
        @if ($description)
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">{{ $description }}</p>
        @endif
    </div>
    @if ($href)
        <a href="{{ $href }}" class="inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-primary-700 transition hover:text-primary-800 hover:underline">
            {{ $linkLabel }}
            <x-icon name="arrow-right" :size="16" />
        </a>
    @endif
</div>
