@extends('layouts.admin')

@section('title', 'Katalog')

@section('content')
    @php
        $hasActiveFilter = filled($filters['search']) || filled($filters['status']);
    @endphp

    <div class="space-y-6">
        <x-admin.page-header
            title="Katalog PDF"
            description="Kelola katalog produk dalam format PDF beserta thumbnail dan status tampilnya."
        >
            <x-shared.button :href="route('admin.catalogs.create')" icon="plus" class="w-full sm:w-auto">
                Tambah Katalog
            </x-shared.button>
        </x-admin.page-header>

        <section class="rounded-2xl border border-line bg-surface p-4 shadow-xs sm:p-5" aria-label="Filter katalog">
            <form method="GET" action="{{ route('admin.catalogs.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="sm:col-span-2 xl:col-span-5">
                    <label for="search" class="form-label">Cari katalog</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                            <x-icon name="search" :size="17" />
                        </span>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Judul katalog..." class="form-input pl-10">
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
                        <x-shared.button :href="route('admin.catalogs.index')" variant="outline" icon="rotate-ccw" icon-only aria-label="Reset filter" title="Reset filter" />
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs" aria-label="Daftar katalog">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3.5 sm:px-5">
                <p class="text-sm font-medium text-ink">Daftar Katalog</p>
                <p class="text-xs text-muted">{{ number_format($catalogs->total(), 0, ',', '.') }} katalog ditemukan</p>
            </div>

            @if ($catalogs->isEmpty())
                <div class="p-4 sm:p-6">
                    <x-shared.empty-state
                        icon="book-open"
                        :title="$hasActiveFilter ? 'Katalog tidak ditemukan' : 'Belum ada katalog'"
                        :description="$hasActiveFilter ? 'Coba ubah kata kunci atau filter status.' : 'Unggah katalog PDF pertama untuk ditampilkan di website.'"
                    >
                        @if ($hasActiveFilter)
                            <x-shared.button :href="route('admin.catalogs.index')" variant="outline" icon="rotate-ccw">Reset Filter</x-shared.button>
                        @else
                            <x-shared.button :href="route('admin.catalogs.create')" icon="plus">Tambah Katalog</x-shared.button>
                        @endif
                    </x-shared.empty-state>
                </div>
            @else
                <x-shared.table-wrapper>
                    <table class="table-base min-w-[900px]">
                        <thead>
                            <tr>
                                <th scope="col">Katalog</th>
                                <th scope="col">Deskripsi</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-center">Urutan</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($catalogs as $catalog)
                                @php
                                    $thumbUrl = $catalog->thumbnail_path
                                        ? \Illuminate\Support\Facades\Storage::disk('public')->url($catalog->thumbnail_path)
                                        : null;
                                @endphp
                                <tr class="transition hover:bg-primary-50/40">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <x-shared.thumbnail :src="$thumbUrl" :alt="$catalog->title" icon="book-open" />
                                            <div class="min-w-0">
                                                <p class="max-w-60 truncate font-semibold text-ink">{{ $catalog->title }}</p>
                                                <p class="mt-0.5 flex items-center gap-1 text-xs text-muted">
                                                    <x-icon name="file-text" :size="13" />
                                                    {{ $catalog->pdf_path ? 'PDF tersedia' : 'PDF belum ada' }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="max-w-64 truncate text-sm text-muted" title="{{ $catalog->description }}">
                                            {{ $catalog->description ?: '-' }}
                                        </p>
                                    </td>
                                    <td>
                                        @if ($catalog->is_active)
                                            <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                                        @else
                                            <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                                        @endif
                                    </td>
                                    <td class="text-center text-sm font-medium text-ink">{{ $catalog->sort_order }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($catalog->pdf_path)
                                                <x-shared.button
                                                    :href="route('admin.catalogs.preview', $catalog)"
                                                    variant="outline"
                                                    size="sm"
                                                    icon="eye"
                                                    icon-only
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    :aria-label="'Pratinjau PDF '.$catalog->title"
                                                    title="Pratinjau PDF"
                                                />
                                            @endif
                                            <x-shared.button
                                                :href="route('admin.catalogs.edit', $catalog)"
                                                variant="outline"
                                                size="sm"
                                                icon="pencil"
                                                icon-only
                                                :aria-label="'Edit katalog '.$catalog->title"
                                                title="Edit"
                                            />
                                            <x-shared.delete-button
                                                :action="route('admin.catalogs.destroy', $catalog)"
                                                :item-name="'katalog '.$catalog->title"
                                                :description="'Katalog '.$catalog->title.' akan dihapus dari daftar katalog.'"
                                                title="Hapus katalog?"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-shared.table-wrapper>

                @if ($catalogs->hasPages())
                    <div class="border-t border-line px-4 py-3 sm:px-5">
                        <x-shared.pagination :paginator="$catalogs" />
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
