@props(['catalog'])

@php
    $thumbnailUrl = $catalog->thumbnail_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($catalog->thumbnail_path)
        : null;
@endphp

<article {{ $attributes->merge(['class' => 'flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-xs transition duration-200 hover:shadow-soft']) }}>
    <div class="aspect-[4/3] overflow-hidden bg-primary-50">
        @if ($thumbnailUrl)
            <img
                src="{{ $thumbnailUrl }}"
                alt="Sampul {{ $catalog->title }}"
                class="size-full object-cover"
                loading="lazy"
            >
        @else
            <span class="flex size-full items-center justify-center text-primary-300">
                <x-icon name="book-open" :size="42" />
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-lg font-semibold text-ink">{{ $catalog->title }}</h3>
        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">
            {{ $catalog->description ?: 'Katalog produk dan rangkaian dQueen Florist.' }}
        </p>

        <div class="mt-auto flex flex-wrap gap-2 pt-5">
            <x-shared.button
                :href="route('public.catalogs.preview', $catalog)"
                target="_blank"
                rel="noopener noreferrer"
                size="sm"
                icon="eye"
            >
                Pratinjau
            </x-shared.button>
            <x-shared.button
                :href="route('public.catalogs.download', $catalog)"
                variant="outline"
                size="sm"
                icon="download"
            >
                Unduh PDF
            </x-shared.button>
        </div>
    </div>
</article>
