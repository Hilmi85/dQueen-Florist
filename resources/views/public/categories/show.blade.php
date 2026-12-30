@extends('layouts.public')

@section('title', $category->name)

@section('meta_description', $category->description ?: 'Koleksi produk kategori '.$category->name.' dari dQueen Florist.')

@section('content')
    @php
        $categoryImage = $category->image_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image_path)
            : null;
    @endphp

    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('public.categories.index') }}" class="transition hover:text-primary-700">Kategori</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">{{ $category->name }}</span>
            </nav>

            <div class="grid items-center gap-6 sm:grid-cols-[minmax(0,1fr)_220px] lg:gap-10">
                <div>
                    <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                        <x-icon name="tags" :size="14" />
                        Kategori
                    </p>
                    <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">{{ $category->name }}</h1>
                    @if ($category->description)
                        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">{{ $category->description }}</p>
                    @endif
                    <p class="mt-4 text-sm text-muted">{{ $products->total() }} produk aktif dalam kategori ini.</p>
                </div>
                @if ($categoryImage)
                    <div class="hidden overflow-hidden rounded-2xl border border-line bg-primary-50 sm:block">
                        <img src="{{ $categoryImage }}" alt="Kategori {{ $category->name }}" class="aspect-[4/3] size-full object-cover">
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-primary-900">Produk {{ $category->name }}</h2>
            <x-shared.button :href="route('public.categories.index')" variant="outline" size="sm" icon="arrow-left">
                Semua Kategori
            </x-shared.button>
        </div>

        @if ($products->isEmpty())
            <div class="mt-6">
                <x-shared.empty-state
                    icon="package"
                    title="Belum ada produk aktif di kategori ini"
                    description="Koleksi untuk kategori ini sedang disiapkan. Silakan lihat kategori lain atau hubungi kami untuk informasi terbaru."
                >
                    <x-shared.button :href="route('public.products.index')" variant="outline" icon="package">Lihat Semua Produk</x-shared.button>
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
