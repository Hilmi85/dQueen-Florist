@extends('layouts.public')

@section('title', 'Katalog')

@section('meta_description', 'Lihat dan unduh katalog PDF rangkaian bunga dan hadiah dQueen Florist.')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Katalog</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="book-open" :size="14" />
                Katalog Digital
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Katalog PDF</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                Pratinjau atau unduh katalog rangkaian pilihan dQueen Florist. Jika pratinjau tidak terbuka di perangkat Anda, gunakan tombol unduh PDF.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($catalogs->isEmpty())
            <x-shared.empty-state
                icon="book-open"
                title="Belum ada katalog aktif"
                description="Katalog PDF sedang disiapkan. Sementara itu, Anda dapat melihat koleksi produk kami atau menghubungi kami langsung."
            >
                <x-shared.button :href="route('public.products.index')" variant="outline" icon="flower-2">Lihat Produk</x-shared.button>
                <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
            </x-shared.empty-state>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($catalogs as $catalog)
                    <x-public.catalog-card :catalog="$catalog" />
                @endforeach
            </div>

            <div class="mt-8">
                <x-shared.pagination :paginator="$catalogs" />
            </div>
        @endif
    </section>
@endsection
