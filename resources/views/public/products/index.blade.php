@extends('layouts.public')

@section('title', 'Produk')

@section('meta_description', 'Jelajahi koleksi rangkaian bunga dan hadiah dQueen Florist. Cari, filter, dan urutkan produk sesuai kebutuhan Anda.')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Produk</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="flower-2" :size="14" />
                Koleksi
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Produk dQueen Florist</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                Temukan rangkaian bunga segar dan hadiah spesial yang tepat untuk setiap momen berharga Anda.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('public.products.index') }}" class="rounded-2xl border border-line bg-surface p-4 shadow-xs sm:p-5" role="search" aria-label="Pencarian dan filter produk">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <label for="product-search" class="form-label">Cari produk</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                            <x-icon name="search" :size="17" />
                        </span>
                        <input
                            id="product-search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            placeholder="Nama atau deskripsi produk"
                            class="form-input pl-10"
                        >
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="product-category" class="form-label">Kategori</label>
                    <select id="product-category" name="category" class="form-input">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $category->id === (string) $filters['category'])>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="product-availability" class="form-label">Ketersediaan</label>
                    <select id="product-availability" name="availability" class="form-input">
                        <option value="">Semua</option>
                        <option value="available" @selected($filters['availability'] === 'available')>Tersedia</option>
                        <option value="unavailable" @selected($filters['availability'] === 'unavailable')>Tidak Tersedia</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="product-flag" class="form-label">Penanda</label>
                    <select id="product-flag" name="flag" class="form-input">
                        <option value="">Semua penanda</option>
                        <option value="featured" @selected($filters['flag'] === 'featured')>Unggulan</option>
                        <option value="popular" @selected($filters['flag'] === 'popular')>Populer</option>
                        <option value="bestseller" @selected($filters['flag'] === 'bestseller')>Bestseller</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-xs">
                    <label for="product-sort" class="form-label">Urutkan</label>
                    <select id="product-sort" name="sort" class="form-input">
                        <option value="default" @selected($filters['sort'] === 'default')>Urutan default</option>
                        <option value="newest" @selected($filters['sort'] === 'newest')>Terbaru</option>
                        <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A–Z</option>
                        <option value="name_desc" @selected($filters['sort'] === 'name_desc')>Nama Z–A</option>
                        <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Harga terendah</option>
                        <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Harga tertinggi</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-shared.button type="submit" icon="filter">Terapkan</x-shared.button>
                    <x-shared.button :href="route('public.products.index')" variant="outline" icon="rotate-ccw">Reset</x-shared.button>
                </div>
            </div>
        </form>

        <div class="mt-8 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-muted">
                Menampilkan <span class="font-semibold text-ink">{{ $products->total() }}</span> produk aktif.
            </p>
            @if ($filters['category'] !== '' && $categories->contains('id', (int) $filters['category']))
                @php $activeCategory = $categories->firstWhere('id', (int) $filters['category']); @endphp
                <a href="{{ route('public.categories.show', $activeCategory->slug) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 transition hover:text-primary-900">
                    <x-icon name="tags" :size="15" />
                    Lihat kategori {{ $activeCategory->name }}
                </a>
            @endif
        </div>

        @if ($products->isEmpty())
            <div class="mt-6">
                <x-shared.empty-state
                    icon="search"
                    title="Produk tidak ditemukan"
                    description="Belum ada produk aktif yang sesuai dengan pencarian atau filter Anda. Coba ubah kata kunci atau reset filter."
                >
                    <x-shared.button :href="route('public.products.index')" variant="outline" icon="rotate-ccw">Reset Filter</x-shared.button>
                    <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
                </x-shared.empty-state>
            </div>
        @else
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-public.product-card :product="$product" />
                @endforeach
            </div>

            <div class="mt-8">
                <x-shared.pagination :paginator="$products" />
            </div>
        @endif
    </section>
@endsection
