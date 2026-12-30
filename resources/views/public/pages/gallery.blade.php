@extends('layouts.public')

@section('title', 'Galeri')

@section('meta_description', 'Lihat dokumentasi rangkaian, kegiatan, dan hasil karya dQueen Florist.')

@section('content')
    @php
        $galleryTotal = $galleryItems->count();
    @endphp

    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Galeri</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="images" :size="14" />
                Galeri
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Galeri dQueen Florist</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                Intip dokumentasi rangkaian bunga, dekorasi, dan momen spesial yang telah kami kerjakan.
            </p>
        </div>
    </section>

    <section
        class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8"
        x-data="{ lightbox: false, active: 0, total: {{ $galleryTotal }} }"
        @keydown.escape.window="lightbox = false"
        @keydown.arrow-left.window="if (lightbox && total > 1) active = (active - 1 + total) % total"
        @keydown.arrow-right.window="if (lightbox && total > 1) active = (active + 1) % total"
    >
        @if ($galleryItems->isEmpty())
            <x-shared.empty-state
                icon="images"
                title="Belum ada foto galeri"
                description="Dokumentasi kegiatan dan hasil karya kami sedang disiapkan. Silakan kembali lagi nanti."
            >
                <x-shared.button :href="route('public.products.index')" variant="outline" icon="flower-2">Lihat Produk</x-shared.button>
                <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
            </x-shared.empty-state>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleryItems as $item)
                    <article class="group overflow-hidden rounded-2xl border border-line bg-surface shadow-xs transition duration-200 hover:shadow-soft">
                        <button
                            type="button"
                            class="relative block aspect-[4/3] w-full overflow-hidden bg-primary-50 text-left"
                            @click="active = {{ $loop->index }}; lightbox = true"
                            aria-label="Perbesar foto galeri: {{ $item->title }}"
                        >
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}"
                                alt="{{ $item->title }}"
                                class="size-full object-cover transition duration-500 group-hover:scale-105"
                                loading="lazy"
                            >
                            <span class="absolute right-3 top-3 flex size-8 items-center justify-center rounded-full bg-primary-900/60 text-white opacity-0 backdrop-blur transition group-hover:opacity-100">
                                <x-icon name="zoom-in" :size="16" />
                            </span>
                        </button>
                        <div class="p-4 sm:p-5">
                            <h2 class="font-display text-lg font-semibold text-ink">{{ $item->title }}</h2>
                            @if ($item->description)
                                <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $item->description }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div
                class="fixed inset-0 z-50 flex items-center justify-center bg-primary-900/90 p-4 backdrop-blur-sm"
                x-show="lightbox"
                x-cloak
                @click.self="lightbox = false"
                role="dialog"
                aria-modal="true"
                aria-label="Pratinjau foto galeri"
            >
                <div class="relative flex max-h-full w-full max-w-4xl flex-col items-center">
                    <button
                        type="button"
                        class="absolute -top-1 right-0 z-10 flex size-10 -translate-y-full items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                        @click="lightbox = false"
                        aria-label="Tutup pratinjau galeri"
                    >
                        <x-icon name="x" :size="20" />
                    </button>

                    <div class="relative w-full overflow-hidden rounded-2xl bg-white/5">
                        @foreach ($galleryItems as $item)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}"
                                alt="{{ $item->title }}"
                                class="mx-auto max-h-[72vh] w-auto max-w-full object-contain"
                                x-show="active === {{ $loop->index }}"
                                @if ($loop->index > 0) style="display: none" @endif
                            >
                        @endforeach
                    </div>

                    <div class="mt-4 min-h-12 text-center">
                        @foreach ($galleryItems as $item)
                            <div x-show="active === {{ $loop->index }}" @if ($loop->index > 0) style="display: none" @endif>
                                <p class="font-medium text-white">{{ $item->title }}</p>
                                @if ($item->description)
                                    <p class="mt-1 text-sm text-primary-100/80">{{ $item->description }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if ($galleryTotal > 1)
                        <div class="mt-3 flex items-center gap-3">
                            <button
                                type="button"
                                class="flex size-10 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                                @click="active = (active - 1 + total) % total"
                                aria-label="Foto sebelumnya"
                            >
                                <x-icon name="chevron-left" :size="20" />
                            </button>
                            <p class="text-sm font-medium text-white" x-text="'Foto ' + (active + 1) + ' dari ' + total" aria-live="polite"></p>
                            <button
                                type="button"
                                class="flex size-10 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                                @click="active = (active + 1) % total"
                                aria-label="Foto berikutnya"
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
