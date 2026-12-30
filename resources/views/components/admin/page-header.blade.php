@props([
    'title',
    'description' => null,
    'backRoute' => null,
    'backLabel' => 'Kembali',
])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($backRoute)
            <a href="{{ route($backRoute) }}" class="mb-2 inline-flex items-center gap-1.5 text-sm font-medium text-muted transition hover:text-primary-700">
                <x-icon name="arrow-left" :size="16" />
                {{ $backLabel }}
            </a>
        @endif
        <h1 class="font-display text-2xl font-semibold text-ink">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-sm text-muted">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2.5">
            {{ $slot }}
        </div>
    @endif
</div>
