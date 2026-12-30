@extends('layouts.public')

@section('title', $product->meta_title ?: $product->name)

@section('meta_description', $product->meta_description ?: \Illuminate\Support\Str::limit($product->description ?: 'Detail produk '.$product->name.' dari dQueen Florist.', 160))

@section('content')
    @php
        $imageCount = $images->count();
        $whatsappFallbackMessage = 'Nomor WhatsApp belum tersedia. Silakan hubungi kami melalui halaman Kontak untuk informasi harga dan ketersediaan produk ini.';
    @endphp

    <section
        class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8"
        x-data="{ active: 0, lightbox: false }"
        @keydown.escape.window="lightbox = false"
        @keydown.arrow-left.window="if (lightbox && {{ $imageCount }} > 1) active = (active - 1 + {{ $imageCount }}) % {{ $imageCount }}"
        @keydown.arrow-right.window="if (lightbox && {{ $imageCount }} > 1) active = (active + 1) % {{ $imageCount }}"
    >
        <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('public.products.index') }}" class="transition hover:text-primary-700">Produk</a>
            @if ($product->category)
                <span aria-hidden="true">/</span>
                <a href="{{ route('public.categories.show', $product->category->slug) }}" class="transition hover:text-primary-700">{{ $product->category->name }}</a>
            @endif
            <span aria-hidden="true">/</span>
            <span class="font-medium text-ink" aria-current="page">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-2 lg:gap-12">
            <div>
                @if ($imageCount > 0)
                    <div class="relative aspect-square overflow-hidden rounded-2xl border border-line bg-primary-50">
                        @foreach ($images as $image)
                            <button
                                type="button"
                                class="block size-full cursor-zoom-in"
                                x-show="active === {{ $loop->index }}"
                                @if ($loop->index > 0) style="display: none" @endif
                                @click="lightbox = true"
                                aria-label="Perbesar gambar {{ $loop->iteration }} dari {{ $imageCount }}: {{ $product->name }}"
                            >
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                                    alt="{{ $image->alt_text ?: $product->name }}"
                                    class="size-full object-cover"
                                >
                            </button>
                        @endforeach
                        <span class="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-primary-900/70 px-2.5 py-1 text-xs font-medium text-white backdrop-blur">
                            <x-icon name="zoom-in" :size="14" />
                            Klik untuk memperbesar
                        </span>
                    </div>

                    @if ($imageCount > 1)
                        <div class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5">
                            @foreach ($images as $image)
                                <button
                                    type="button"
                                    class="aspect-square overflow-hidden rounded-xl bg-primary-50 transition"
                                    :class="active === {{ $loop->index }} ? 'ring-2 ring-primary-500 ring-offset-2 ring-offset-background' : 'ring-1 ring-line hover:ring-primary-300'"
                                    @click="active = {{ $loop->index }}"
                                    :aria-pressed="(active === {{ $loop->index }}).toString()"
                                    aria-label="Tampilkan gambar {{ $loop->iteration }}: {{ $product->name }}"
                                >
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                                        alt="{{ $image->alt_text ?: $product->name }}"
                                        class="size-full object-cover"
                                        loading="lazy"
                                    >
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="flex aspect-square items-center justify-center rounded-2xl border border-dashed border-line bg-surface text-primary-300">
                        <div class="text-center">
                            <x-icon name="flower-2" :size="64" class="mx-auto" />
                            <p class="mt-3 text-sm font-medium text-muted">Gambar produk belum tersedia</p>
                        </div>
                    </div>
                @endif
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($product->category)
                        <a
                            href="{{ route('public.categories.show', $product->category->slug) }}"
                            class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200 transition hover:bg-primary-100"
                        >
                            <x-icon name="tags" :size="13" />
                            {{ $product->category->name }}
                        </a>
                    @endif
                    @if ($product->is_available)
                        <x-shared.badge variant="success" icon="circle-check">Tersedia</x-shared.badge>
                    @else
                        <x-shared.badge variant="danger" icon="circle-minus">Tidak Tersedia</x-shared.badge>
                    @endif
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                    @if ($product->is_featured)
                        <x-shared.badge variant="primary" icon="star">Unggulan</x-shared.badge>
                    @endif
                    @if ($product->is_popular)
                        <x-shared.badge variant="info" icon="flame">Populer</x-shared.badge>
                    @endif
                    @if ($product->is_bestseller)
                        <x-shared.badge variant="warning" icon="trophy">Bestseller</x-shared.badge>
                    @endif
                </div>

                <h1 class="mt-3 font-display text-3xl font-semibold leading-tight text-primary-900 sm:text-4xl">{{ $product->name }}</h1>

                <div class="mt-5 rounded-2xl border border-line bg-surface p-5 shadow-xs">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-muted">{{ $product->price_type_label }}</p>
                    <p class="mt-1 font-display text-2xl font-semibold text-primary-800 sm:text-3xl">{{ $product->formatted_price }}</p>
                    @if ($product->price_type === 'starting_from')
                        <p class="mt-1 text-xs text-muted">Harga dapat menyesuaikan ukuran, bunga, dan kebutuhan rangkaian.</p>
                    @elseif ($product->price_type === 'contact')
                        <p class="mt-1 text-xs text-muted">Hubungi kami untuk mendapatkan penawaran harga terbaru.</p>
                    @endif
                </div>

                <div class="mt-5">
                    <h2 class="text-sm font-semibold text-ink">Deskripsi Produk</h2>
                    @if ($product->description)
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-muted sm:text-base">{{ $product->description }}</p>
                    @else
                        <p class="mt-2 text-sm leading-relaxed text-muted">Deskripsi produk belum tersedia.</p>
                    @endif
                </div>

                <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    @if ($whatsappUrl)
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-secondary-600 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-secondary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-600"
                            aria-label="Tanya {{ $product->name }} melalui WhatsApp"
                        >
                            <x-brand-icon name="whatsapp" :size="18" />
                            <span>Tanya Produk via WhatsApp</span>
                        </a>
                    @else
                        <p class="rounded-lg bg-primary-50 px-4 py-3 text-sm leading-relaxed text-primary-800">
                            {{ $whatsappFallbackMessage }}
                        </p>
                    @endif
                    <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle" size="lg">
                        Hubungi Kami
                    </x-shared.button>
                </div>

                @if ($whatsappUrl)
                    <p class="mt-2.5 text-xs leading-relaxed text-muted">
                        Tombol WhatsApp akan membuka percakapan berisi nama produk dan tautan halaman produk ini.
                    </p>
                @endif

                <div class="mt-6 flex flex-wrap gap-3 border-t border-line pt-6">
                    <x-shared.button :href="route('public.products.index')" variant="ghost" icon="arrow-left">
                        Kembali ke Daftar Produk
                    </x-shared.button>
                    @if ($product->category)
                        <x-shared.button :href="route('public.categories.show', $product->category->slug)" variant="ghost" icon="tags">
                            Produk {{ $product->category->name }} Lainnya
                        </x-shared.button>
                    @endif
                </div>
            </div>
        </div>

        @if ($imageCount > 0)
            <div
                class="fixed inset-0 z-50 flex items-center justify-center bg-primary-900/90 p-4 backdrop-blur-sm"
                x-show="lightbox"
                x-cloak
                @click.self="lightbox = false"
                role="dialog"
                aria-modal="true"
                aria-label="Pratinjau gambar {{ $product->name }}"
            >
                <div class="relative flex max-h-full w-full max-w-4xl flex-col items-center">
                    <button
                        type="button"
                        class="absolute -top-1 right-0 z-10 flex size-10 -translate-y-full items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25 sm:-right-2"
                        @click="lightbox = false"
                        aria-label="Tutup pratinjau gambar"
                    >
                        <x-icon name="x" :size="20" />
                    </button>

                    <div class="relative w-full overflow-hidden rounded-2xl bg-white/5">
                        @foreach ($images as $image)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                                alt="{{ $image->alt_text ?: $product->name }}"
                                class="mx-auto max-h-[75vh] w-auto max-w-full object-contain"
                                x-show="active === {{ $loop->index }}"
                                @if ($loop->index > 0) style="display: none" @endif
                            >
                        @endforeach
                    </div>

                    @if ($imageCount > 1)
                        <div class="mt-4 flex items-center gap-3">
                            <button
                                type="button"
                                class="flex size-10 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                                @click="active = (active - 1 + {{ $imageCount }}) % {{ $imageCount }}"
                                aria-label="Gambar sebelumnya"
                            >
                                <x-icon name="chevron-left" :size="20" />
                            </button>
                            <p class="text-sm font-medium text-white" x-text="'Gambar ' + (active + 1) + ' dari {{ $imageCount }}'" aria-live="polite"></p>
                            <button
                                type="button"
                                class="flex size-10 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                                @click="active = (active + 1) % {{ $imageCount }}"
                                aria-label="Gambar berikutnya"
                            >
                                <x-icon name="chevron-right" :size="20" />
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
