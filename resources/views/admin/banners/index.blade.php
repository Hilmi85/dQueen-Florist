@extends('layouts.admin')

@section('title', 'Banner')

@section('content')
    @php
        $hasActiveFilter = filled($filters['search']) || filled($filters['status']);
    @endphp

    <div class="space-y-6">
        <x-admin.page-header
            title="Banner Promosi"
            description="Kelola banner promosi yang tampil di beranda website."
        >
            <x-shared.button :href="route('admin.banners.create')" icon="plus" class="w-full sm:w-auto">
                Tambah Banner
            </x-shared.button>
        </x-admin.page-header>

        <section class="rounded-2xl border border-line bg-surface p-4 shadow-xs sm:p-5" aria-label="Filter banner">
            <form method="GET" action="{{ route('admin.banners.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="sm:col-span-2 xl:col-span-5">
                    <label for="search" class="form-label">Cari banner</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                            <x-icon name="search" :size="17" />
                        </span>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Judul banner..." class="form-input pl-10">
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
                        <option value="title" @selected($filters['sort'] === 'title')>Judul</option>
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
                <div class="flex items-center gap-2 sm:col-span-2 xl:col-span-1">
                    <x-shared.button type="submit" icon="filter" icon-only aria-label="Terapkan filter" title="Terapkan filter" />
                    @if ($hasActiveFilter)
                        <x-shared.button :href="route('admin.banners.index')" variant="outline" icon="rotate-ccw" icon-only aria-label="Reset filter" title="Reset filter" />
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs" aria-label="Daftar banner">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3.5 sm:px-5">
                <p class="text-sm font-medium text-ink">Daftar Banner</p>
                <p class="text-xs text-muted">{{ number_format($banners->total(), 0, ',', '.') }} banner ditemukan</p>
            </div>

            @if ($banners->isEmpty())
                <div class="p-4 sm:p-6">
                    <x-shared.empty-state
                        icon="image"
                        :title="$hasActiveFilter ? 'Banner tidak ditemukan' : 'Belum ada banner'"
                        :description="$hasActiveFilter ? 'Coba ubah kata kunci atau filter status.' : 'Tambahkan banner pertama untuk mempercantik beranda website.'"
                    >
                        @if ($hasActiveFilter)
                            <x-shared.button :href="route('admin.banners.index')" variant="outline" icon="rotate-ccw">Reset Filter</x-shared.button>
                        @else
                            <x-shared.button :href="route('admin.banners.create')" icon="plus">Tambah Banner</x-shared.button>
                        @endif
                    </x-shared.empty-state>
                </div>
            @else
                <x-shared.table-wrapper>
                    <table class="table-base min-w-[900px]">
                        <thead>
                            <tr>
                                <th scope="col">Banner</th>
                                <th scope="col">Tombol</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-center">Urutan</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($banners as $banner)
                                <tr class="transition hover:bg-primary-50/40">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-14 w-24 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-primary-50 text-primary-500">
                                                @if ($banner->image_path)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path) }}" alt="{{ $banner->title }}" class="size-full object-cover" loading="lazy">
                                                @else
                                                    <x-icon name="image" :size="20" />
                                                @endif
                                            </span>
                                            <div class="min-w-0">
                                                <p class="max-w-56 truncate font-semibold text-ink">{{ $banner->title }}</p>
                                                <p class="max-w-56 truncate text-xs text-muted">{{ $banner->subtitle ?: '-' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($banner->button_label)
                                            <p class="text-sm font-medium text-ink">{{ $banner->button_label }}</p>
                                            <p class="max-w-44 truncate text-xs text-muted" title="{{ $banner->button_link }}">{{ $banner->button_link }}</p>
                                        @else
                                            <span class="text-sm text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($banner->is_active)
                                            <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                                        @else
                                            <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                                        @endif
                                    </td>
                                    <td class="text-center text-sm font-medium text-ink">{{ $banner->sort_order }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            <x-shared.button
                                                :href="route('admin.banners.edit', $banner)"
                                                variant="outline"
                                                size="sm"
                                                icon="pencil"
                                                icon-only
                                                :aria-label="'Edit banner '.$banner->title"
                                                title="Edit"
                                            />
                                            <x-shared.delete-button
                                                :action="route('admin.banners.destroy', $banner)"
                                                :item-name="'banner '.$banner->title"
                                                :description="'Banner '.$banner->title.' akan dihapus permanen beserta gambarnya.'"
                                                title="Hapus banner?"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-shared.table-wrapper>

                @if ($banners->hasPages())
                    <div class="border-t border-line px-4 py-3 sm:px-5">
                        <x-shared.pagination :paginator="$banners" />
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
