@props([
    'title' => null,
    'description' => null,
    'icon' => null,
    'iconClass' => 'bg-primary-50 text-primary-600',
    'padding' => 'p-5 sm:p-6',
])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-surface shadow-xs '.$padding]) }}>
    @if ($title)
        <div class="flex items-center gap-3">
            @if ($icon)
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $iconClass }}">
                    <x-icon :name="$icon" :size="20" />
                </span>
            @endif
            <div class="min-w-0">
                <h2 class="font-display text-base font-semibold text-ink">{{ $title }}</h2>
                @if ($description)
                    <p class="text-xs text-muted">{{ $description }}</p>
                @endif
            </div>
        </div>
    @endif

    <div class="{{ $title ? 'mt-5' : '' }}">
        {{ $slot }}
    </div>
</section>
