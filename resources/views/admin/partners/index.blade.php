@extends('layouts.admin')

@section('title', 'Mitra')

@section('content')
    @php
        $hasActiveFilter = filled($filters['search']) || filled($filters['status']);
    @endphp

    <div class="space-y-6">
        <x-admin.page-header
            title="Mitra"
            description="Kelola logo dan informasi mitra kerja sama dQueen Florist."
        >
            <x-shared.button :href="route('admin.partners.create')" icon="plus" class="w-full sm:w-auto">
                Tambah Mitra
            </x-shared.button>
        </x-admin.page-header>

        <section class="rounded-2xl border border-line bg-surface p-4 shadow-xs sm:p-5" aria-label="Filter mitra">
            <form method="GET" action="{{ route('admin.partners.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-12 xl:items-end">
                <div class="sm:col-span-2 xl:col-span-5">
                    <label for="search" class="form-label">Cari mitra</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-muted">
                            <x-icon name="search" :size="17" />
                        </span>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] }}" placeholder="Nama mitra..." class="form-input pl-10">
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
                        <x-shared.button :href="route('admin.partners.index')" variant="outline" icon="rotate-ccw" icon-only aria-label="Reset filter" title="Reset filter" />
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs" aria-label="Daftar mitra">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3.5 sm:px-5">
                <p class="text-sm font-medium text-ink">Daftar Mitra</p>
                <p class="text-xs text-muted">{{ number_format($partners->total(), 0, ',', '.') }} mitra ditemukan</p>
            </div>

            @if ($partners->isEmpty())
                <div class="p-4 sm:p-6">
                    <x-shared.empty-state
                        icon="handshake"
                        :title="$hasActiveFilter ? 'Mitra tidak ditemukan' : 'Belum ada mitra'"
                        :description="$hasActiveFilter ? 'Coba ubah kata kunci atau filter status.' : 'Tambahkan mitra pertama untuk ditampilkan di website.'"
                    >
                        @if ($hasActiveFilter)
                            <x-shared.button :href="route('admin.partners.index')" variant="outline" icon="rotate-ccw">Reset Filter</x-shared.button>
                        @else
                            <x-shared.button :href="route('admin.partners.create')" icon="plus">Tambah Mitra</x-shared.button>
                        @endif
                    </x-shared.empty-state>
                </div>
            @else
                <x-shared.table-wrapper>
                    <table class="table-base min-w-[900px]">
                        <thead>
                            <tr>
                                <th scope="col">Mitra</th>
                                <th scope="col">Website</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-center">Urutan</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($partners as $partner)
                                <tr class="transition hover:bg-primary-50/40">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <span class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-white p-1.5">
                                                @if ($partner->logo_path)
                                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($partner->logo_path) }}" alt="Logo {{ $partner->name }}" class="size-full object-contain" loading="lazy">
                                                @else
                                                    <x-icon name="handshake" :size="20" class="text-primary-500" />
                                                @endif
                                            </span>
                                            <div class="min-w-0">
                                                <p class="max-w-56 truncate font-semibold text-ink">{{ $partner->name }}</p>
                                                <p class="max-w-64 truncate text-xs text-muted">{{ $partner->description ?: '-' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($partner->website_url)
                                            <a
                                                href="{{ $partner->website_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex max-w-52 items-center gap-1.5 text-sm font-medium text-primary-700 transition hover:text-primary-800 hover:underline"
                                                title="{{ $partner->website_url }}"
                                            >
                                                <x-icon name="external-link" :size="14" />
                                                <span class="truncate">{{ preg_replace('#^https?://#i', '', rtrim($partner->website_url, '/')) }}</span>
                                            </a>
                                        @else
                                            <span class="text-sm text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($partner->is_active)
                                            <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                                        @else
                                            <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                                        @endif
                                    </td>
                                    <td class="text-center text-sm font-medium text-ink">{{ $partner->sort_order }}</td>
                                    <td>
                                        <div class="flex items-center justify-end gap-1">
                                            <x-shared.button
                                                :href="route('admin.partners.edit', $partner)"
                                                variant="outline"
                                                size="sm"
                                                icon="pencil"
                                                icon-only
                                                :aria-label="'Edit mitra '.$partner->name"
                                                title="Edit"
                                            />
                                            <x-shared.delete-button
                                                :action="route('admin.partners.destroy', $partner)"
                                                :item-name="'mitra '.$partner->name"
                                                :description="'Mitra '.$partner->name.' akan dihapus permanen beserta logonya.'"
                                                title="Hapus mitra?"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-shared.table-wrapper>

                @if ($partners->hasPages())
                    <div class="border-t border-line px-4 py-3 sm:px-5">
                        <x-shared.pagination :paginator="$partners" />
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
