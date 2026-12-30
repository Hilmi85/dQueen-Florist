@extends('layouts.admin')

@section('title', 'Kategori')

@section('content')
    @php
        $hasActiveFilter = filled($filters['search']) || filled($filters['status']);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-semibold text-ink">Kategori Produk</h1>
                <p class="mt-1 text-sm text-muted">Kelola kategori agar produk mudah ditemukan oleh pengunjung.</p>
            </div>
            <x-shared.button :href="route('admin.categories.create')" icon="plus" class="w-full sm:w-auto">
                Tambah Kategori
            </x-shared.button>
        </div>

        <section class="rounded-2xl border border-line bg-surface p-4 shadow-xs sm:p-5" aria-label="Filter kategori">
            <form method="GET" action="{{ route('admin.categories.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="sm:col-span-2 xl:col-span-4">
                    <label for="search" class="form-label">Cari kategori</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                            <x-icon name="search" :size="17" />
                        </span>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Nama atau slug..." class="form-input pl-10">
                    </div>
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
                    <label for="sort" class="form-label">Urutkan</label>
                    <select id="sort" name="sort" class="form-input">
                        <option value="sort_order" @selected($filters['sort'] === 'sort_order')>Urutan</option>
                        <option value="name" @selected($filters['sort'] === 'name')>Nama</option>
                        <option value="slug" @selected($filters['sort'] === 'slug')>Slug</option>
                        <option value="created_at" @selected($filters['sort'] === 'created_at')>Terbaru</option>
                    </select>
                </div>

                <div class="xl:col-span-2">
                    <label for="direction" class="form-label">Arah</label>
                    <select id="direction" name="direction" class="form-input">
                        <option value="asc" @selected($filters['direction'] === 'asc')>Naik (A-Z)</option>
                        <option value="desc" @selected($filters['direction'] === 'desc')>Turun (Z-A)</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-2">
                    <x-shared.button type="submit" icon="filter" class="flex-1">Terapkan</x-shared.button>
                    @if ($hasActiveFilter)
                        <x-shared.button :href="route('admin.categories.index')" variant="outline" icon="rotate-ccw" icon-only aria-label="Reset filter" title="Reset filter" />
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs" aria-label="Daftar kategori">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3.5 sm:px-5">
                <p class="text-sm font-medium text-ink">Daftar Kategori</p>
                <p class="text-xs text-muted">{{ number_format($categories->total(), 0, ',', '.') }} kategori ditemukan</p>
            </div>

            @if ($categories->isEmpty())
                <div class="p-4 sm:p-6">
                    <x-shared.empty-state
                        icon="tags"
                        :title="$hasActiveFilter ? 'Kategori tidak ditemukan' : 'Belum ada kategori'"
                        :description="$hasActiveFilter ? 'Coba ubah kata kunci atau filter status untuk menemukan kategori.' : 'Tambahkan kategori pertama untuk mulai mengelompokkan produk.'"
                    >
                        @if ($hasActiveFilter)
                            <x-shared.button :href="route('admin.categories.index')" variant="outline" icon="rotate-ccw">Reset Filter</x-shared.button>
                        @else
                            <x-shared.button :href="route('admin.categories.create')" icon="plus">Tambah Kategori</x-shared.button>
                        @endif
                    </x-shared.empty-state>
                </div>
            @else
                <x-shared.table-wrapper>
                    <table class="table-base min-w-[860px]">
                        <thead>
                            <tr>
                                <th scope="col">Kategori</th>
                                <th scope="col">Deskripsi</th>
                                <th scope="col" class="text-center">Produk</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-center">Urutan</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                @php
                                    $imageUrl = $category->image_path
                                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image_path)
                                        : null;
                                @endphp
                                <tr class="transition hover:bg-primary-50/40">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <x-shared.thumbnail :src="$imageUrl" :alt="$category->name" icon="tags" />
                                            <div class="min-w-0">
                                                <p class="max-w-56 truncate font-semibold text-ink">{{ $category->name }}</p>
                                                <p class="max-w-56 truncate text-xs text-muted">{{ $category->slug }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="max-w-64 truncate text-sm text-muted" title="{{ $category->description }}">
                                            {{ $category->description ?: '-' }}
                                        </p>
                                    </td>
                                    <td class="text-center">
                                        <x-shared.badge variant="neutral">{{ $category->products_count }}</x-shared.badge>
                                    </td>
                                    <td>
                                        @if ($category->is_active)
                                            <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                                        @else
                                            <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                                        @endif
                                    </td>
                                    <td class="text-center text-sm font-medium text-ink">{{ $category->sort_order }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            <x-shared.button
                                                :href="route('admin.categories.edit', $category)"
                                                variant="outline"
                                                size="sm"
                                                icon="pencil"
                                                icon-only
                                                :aria-label="'Edit kategori '.$category->name"
                                                title="Edit"
                                            />
                                            @if ($category->products_count === 0)
                                                <x-shared.delete-button
                                                    :action="route('admin.categories.destroy', $category)"
                                                    :item-name="'kategori '.$category->name"
                                                    :description="'Kategori '.$category->name.' akan dihapus dari daftar kategori.'"
                                                    title="Hapus kategori?"
                                                />
                                            @else
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="cursor-not-allowed rounded-lg p-2 text-muted/40"
                                                    title="Tidak dapat dihapus karena masih memiliki produk"
                                                    aria-label="Tidak dapat menghapus kategori {{ $category->name }} karena masih memiliki produk"
                                                >
                                                    <x-icon name="trash-2" :size="18" />
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-shared.table-wrapper>

                @if ($categories->hasPages())
                    <div class="border-t border-line px-4 py-3 sm:px-5">
                        <x-shared.pagination :paginator="$categories" />
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
