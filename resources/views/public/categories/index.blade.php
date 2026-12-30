@extends('layouts.public')

@section('title', 'Kategori')

@section('meta_description', 'Jelajahi kategori rangkaian bunga dan hadiah dQueen Florist.')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Kategori</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="tags" :size="14" />
                Kategori
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Kategori Produk</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                Temukan rangkaian bunga dan hadiah sesuai momen, suasana, dan kebutuhan Anda.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($categories->isEmpty())
            <x-shared.empty-state
                icon="tags"
                title="Belum ada kategori aktif"
                description="Kategori produk sedang disiapkan. Silakan kembali lagi nanti atau hubungi kami untuk informasi koleksi terbaru."
            >
                <x-shared.button :href="route('public.products.index')" variant="outline" icon="package">Lihat Semua Produk</x-shared.button>
                <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
            </x-shared.empty-state>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($categories as $category)
                    <article class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-xs transition duration-200 hover:-translate-y-0.5 hover:shadow-soft">
                        <a
                            href="{{ route('public.categories.show', $category->slug) }}"
                            class="relative block aspect-[4/3] overflow-hidden bg-primary-50"
                            aria-label="Lihat produk kategori {{ $category->name }}"
                        >
                            @if ($category->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image_path) }}"
                                    alt="Kategori {{ $category->name }}"
                                    class="size-full object-cover transition duration-500 group-hover:scale-105"
                                    loading="lazy"
                                >
                            @else
                                <span class="flex size-full items-center justify-center text-primary-300">
                                    <x-icon name="flower-2" :size="42" />
                                </span>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <h2 class="font-display text-lg font-semibold text-ink">
                                <a href="{{ route('public.categories.show', $category->slug) }}" class="transition hover:text-primary-700">
                                    {{ $category->name }}
                                </a>
                            </h2>
                            @if ($category->description)
                                <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-muted">{{ $category->description }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                <span class="text-xs font-medium text-muted">{{ $category->products_count }} produk aktif</span>
                                <a
                                    href="{{ route('public.categories.show', $category->slug) }}"
                                    class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 transition hover:text-primary-900"
                                >
                                    Lihat
                                    <x-icon name="arrow-right" :size="15" />
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
