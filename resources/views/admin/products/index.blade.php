@extends('layouts.admin')

@section('title', 'Produk')

@section('content')
    @php
        $hasActiveFilter = filled($filters['search'])
            || filled($filters['category_id'])
            || filled($filters['status'])
            || filled($filters['availability'])
            || filled($filters['flag']);
    @endphp

    <div class="space-y-6">
        <x-admin.page-header
            title="Produk"
            description="Kelola produk, harga, ketersediaan, penanda, dan galeri gambar produk."
        >
            <x-shared.button :href="route('admin.products.create')" icon="plus" class="w-full sm:w-auto">
                Tambah Produk
            </x-shared.button>
        </x-admin.page-header>

        <section class="rounded-2xl border border-line bg-surface p-4 shadow-xs sm:p-5" aria-label="Filter produk">
            <form method="GET" action="{{ route('admin.products.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="sm:col-span-2 xl:col-span-3">
                    <label for="search" class="form-label">Cari produk</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                            <x-icon name="search" :size="17" />
                        </span>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Nama atau slug..." class="form-input pl-10">
                    </div>
                </div>

                <div class="xl:col-span-2">
                    <label for="category_id" class="form-label">Kategori</label>
                    <select id="category_id" name="category_id" class="form-input">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-input">
                        <option value="">Semua status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="availability" class="form-label">Ketersediaan</label>
                    <select id="availability" name="availability" class="form-input">
                        <option value="">Semua</option>
                        <option value="available" @selected($filters['availability'] === 'available')>Tersedia</option>
                        <option value="unavailable" @selected($filters['availability'] === 'unavailable')>Tidak Tersedia</option>
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="flag" class="form-label">Penanda</label>
                    <select id="flag" name="flag" class="form-input">
                        <option value="">Semua penanda</option>
                        <option value="featured" @selected($filters['flag'] === 'featured')>Unggulan</option>
                        <option value="popular" @selected($filters['flag'] === 'popular')>Populer</option>
                        <option value="bestseller" @selected($filters['flag'] === 'bestseller')>Bestseller</option>
                    </select>
                </div>

                <div class="xl:col-span-1">
                    <label for="sort" class="form-label">Urutkan</label>
                    <select id="sort" name="sort" class="form-input">
                        <option value="sort_order" @selected($filters['sort'] === 'sort_order')>Urutan</option>
                        <option value="name" @selected($filters['sort'] === 'name')>Nama</option>
                        <option value="price" @selected($filters['sort'] === 'price')>Harga</option>
                        <option value="created_at" @selected($filters['sort'] === 'created_at')>Terbaru</option>
                    </select>
                </div>

                <div class="xl:col-span-2 flex items-center gap-2">
                    <label for="direction" class="sr-only">Arah pengurutan</label>
                    <select id="direction" name="direction" class="form-input">
                        <option value="asc" @selected($filters['direction'] === 'asc')>Naik (A-Z)</option>
                        <option value="desc" @selected($filters['direction'] === 'desc')>Turun (Z-A)</option>
                    </select>
                    <x-shared.button type="submit" icon="filter" icon-only aria-label="Terapkan filter" title="Terapkan filter" />
                    @if ($hasActiveFilter)
                        <x-shared.button :href="route('admin.products.index')" variant="outline" icon="rotate-ccw" icon-only aria-label="Reset filter" title="Reset filter" />
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs" aria-label="Daftar produk">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3.5 sm:px-5">
                <p class="text-sm font-medium text-ink">Daftar Produk</p>
                <p class="text-xs text-muted">{{ number_format($products->total(), 0, ',', '.') }} produk ditemukan</p>
            </div>

            @if ($products->isEmpty())
                <div class="p-4 sm:p-6">
                    <x-shared.empty-state
                        icon="package"
                        :title="$hasActiveFilter ? 'Produk tidak ditemukan' : 'Belum ada produk'"
                        :description="$hasActiveFilter ? 'Coba ubah kata kunci atau filter untuk menemukan produk.' : 'Tambahkan produk pertama untuk mulai melengkapi katalog.'"
                    >
                        @if ($hasActiveFilter)
                            <x-shared.button :href="route('admin.products.index')" variant="outline" icon="rotate-ccw">Reset Filter</x-shared.button>
                        @else
                            <x-shared.button :href="route('admin.products.create')" icon="plus">Tambah Produk</x-shared.button>
                        @endif
                    </x-shared.empty-state>
                </div>
            @else
                <x-shared.table-wrapper>
                    <table class="table-base min-w-[1080px]">
                        <thead>
                            <tr>
                                <th scope="col">Produk</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Harga</th>
                                <th scope="col">Status &amp; Penanda</th>
                                <th scope="col" class="text-center">Urutan</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr class="transition hover:bg-primary-50/40">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <x-shared.thumbnail
                                                :src="$product->primaryImage ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->primaryImage->image_path) : null"
                                                :alt="$product->primaryImage?->alt_text ?: $product->name"
                                                icon="package"
                                            />
                                            <div class="min-w-0">
                                                <p class="max-w-56 truncate font-semibold text-ink">{{ $product->name }}</p>
                                                <p class="max-w-56 truncate text-xs text-muted">{{ $product->slug }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap text-sm text-muted">{{ $product->category?->name ?? '-' }}</td>
                                    <td class="whitespace-nowrap">
                                        <p class="text-sm font-medium text-ink">{{ $product->formatted_price }}</p>
                                        <p class="text-xs text-muted">{{ $product->price_type_label }}</p>
                                    </td>
                                    <td>
                                        <div class="flex max-w-64 flex-wrap gap-1.5">
                                            @if ($product->is_active)
                                                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                                            @else
                                                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                                            @endif
                                            @if ($product->is_available)
                                                <x-shared.badge variant="success" icon="circle-check">Tersedia</x-shared.badge>
                                            @else
                                                <x-shared.badge variant="danger" icon="circle-x">Tidak Tersedia</x-shared.badge>
                                            @endif
                                            @if ($product->is_featured)
                                                <x-shared.badge variant="warning" icon="star">Unggulan</x-shared.badge>
                                            @endif
                                            @if ($product->is_popular)
                                                <x-shared.badge variant="info" icon="flame">Populer</x-shared.badge>
                                            @endif
                                            @if ($product->is_bestseller)
                                                <x-shared.badge variant="primary" icon="trophy">Bestseller</x-shared.badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center text-sm font-medium text-ink">{{ $product->sort_order }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            <x-shared.button
                                                :href="route('admin.products.edit', $product)"
                                                variant="outline"
                                                size="sm"
                                                icon="pencil"
                                                icon-only
                                                :aria-label="'Edit produk '.$product->name"
                                                title="Edit"
                                            />
                                            <x-shared.delete-button
                                                :action="route('admin.products.destroy', $product)"
                                                :item-name="'produk '.$product->name"
                                                :description="'Produk '.$product->name.' akan dihapus dari daftar produk.'"
                                                title="Hapus produk?"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-shared.table-wrapper>

                @if ($products->hasPages())
                    <div class="border-t border-line px-4 py-3 sm:px-5">
                        <x-shared.pagination :paginator="$products" />
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
