@props(['product'])

@php
    $imageUrl = $product->primaryImage
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->primaryImage->image_path)
        : null;
    $imageAlt = $product->primaryImage?->alt_text ?: $product->name;
    $whatsappUrl = \App\Support\WhatsApp::productLink($product);
@endphp

<article {{ $attributes->merge(['class' => 'group flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-xs transition duration-200 hover:-translate-y-0.5 hover:shadow-soft']) }}>
    <a
        href="{{ route('public.products.show', $product->slug) }}"
        class="relative block aspect-[4/3] overflow-hidden bg-primary-50"
        aria-label="Lihat detail {{ $product->name }}"
    >
        @if ($imageUrl)
            <img
                src="{{ $imageUrl }}"
                alt="{{ $imageAlt }}"
                class="size-full object-cover transition duration-500 group-hover:scale-105"
                loading="lazy"
            >
        @else
            <span class="flex size-full items-center justify-center text-primary-300">
                <x-icon name="flower-2" :size="42" />
            </span>
        @endif

        <span class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @if ($product->is_featured)
                <x-shared.badge variant="primary" icon="star">Unggulan</x-shared.badge>
            @endif
            @if ($product->is_popular)
                <x-shared.badge variant="info" icon="flame">Populer</x-shared.badge>
            @endif
            @if ($product->is_bestseller)
                <x-shared.badge variant="warning" icon="trophy">Bestseller</x-shared.badge>
            @endif
        </span>
    </a>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            @if ($product->category)
                <a
                    href="{{ route('public.categories.show', $product->category->slug) }}"
                    class="font-medium text-primary-700 transition hover:text-primary-800 hover:underline"
                >
                    {{ $product->category->name }}
                </a>
            @endif
            @if ($product->is_available)
                <x-shared.badge variant="success" icon="circle-check">Tersedia</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Tidak Tersedia</x-shared.badge>
            @endif
        </div>

        <h3 class="mt-2 font-display text-lg font-semibold leading-snug text-ink">
            <a href="{{ route('public.products.show', $product->slug) }}" class="transition hover:text-primary-700">
                {{ $product->name }}
            </a>
        </h3>

        @if ($product->description)
            <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-muted">{{ $product->description }}</p>
        @endif

        <div class="mt-auto pt-4">
            <p class="font-semibold text-primary-800">{{ $product->formatted_price }}</p>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-shared.button
                    :href="route('public.products.show', $product->slug)"
                    variant="outline"
                    size="sm"
                    icon="eye"
                >
                    Detail
                </x-shared.button>

                @if ($whatsappUrl)
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-secondary-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-secondary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-600"
                        aria-label="Tanya {{ $product->name }} via WhatsApp"
                    >
                        <x-brand-icon name="whatsapp" :size="15" />
                        <span>WhatsApp</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</article>
