@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $quickActions = array_values(array_filter([
            ['route' => 'admin.products.create', 'label' => 'Tambah Produk', 'icon' => 'package-plus'],
            ['route' => 'admin.categories.create', 'label' => 'Tambah Kategori', 'icon' => 'tags'],
            ['route' => 'admin.catalogs.create', 'label' => 'Tambah Katalog', 'icon' => 'book-open'],
            ['route' => 'admin.banners.create', 'label' => 'Tambah Banner', 'icon' => 'image-plus'],
        ], fn (array $action) => \Illuminate\Support\Facades\Route::has($action['route'])));

        $productMetrics = [
            ['label' => 'Tersedia', 'value' => $productSummary['available'], 'icon' => 'circle-check', 'class' => 'text-success'],
            ['label' => 'Tidak Tersedia', 'value' => $productSummary['unavailable'], 'icon' => 'circle-x', 'class' => 'text-danger'],
            ['label' => 'Unggulan', 'value' => $productSummary['featured'], 'icon' => 'star', 'class' => 'text-amber-600'],
            ['label' => 'Populer', 'value' => $productSummary['popular'], 'icon' => 'flame', 'class' => 'text-primary-600'],
            ['label' => 'Bestseller', 'value' => $productSummary['bestseller'], 'icon' => 'trophy', 'class' => 'text-secondary-600'],
        ];
    @endphp

    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary-700 via-primary-800 to-primary-900 p-6 text-white shadow-soft sm:p-8">
            <div class="pointer-events-none absolute -right-10 -top-10 size-48 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 right-24 size-40 rounded-full bg-secondary-400/20 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-primary-100">
                        <x-icon name="sparkles" :size="13" />
                        Ringkasan Konten
                    </p>
                    <h1 class="mt-4 font-display text-2xl font-semibold sm:text-3xl">Halo, {{ auth()->user()->name ?? 'Admin' }}</h1>
                    <p class="mt-2 text-sm leading-relaxed text-primary-100/85">
                        Pantau data katalog dan konten dQueen Florist dari satu tempat. Gunakan menu di samping untuk mengelola konten yang tersedia.
                    </p>
                </div>

                @if (count($quickActions) > 0)
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($quickActions as $action)
                            <a href="{{ route($action['route']) }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/20 transition hover:bg-white/20">
                                <x-icon :name="$action['icon']" :size="16" />
                                {{ $action['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section aria-labelledby="summary-heading">
            <div class="mb-4 flex items-center justify-between gap-4">
                <div>
                    <h2 id="summary-heading" class="font-display text-lg font-semibold text-ink">Ringkasan Data</h2>
                    <p class="mt-0.5 text-sm text-muted">Jumlah data yang tersimpan di dashboard.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($summaryCards as $card)
                    @php $hasRoute = \Illuminate\Support\Facades\Route::has($card['route']); @endphp
                    @if ($hasRoute)
                        <a href="{{ route($card['route']) }}" class="group rounded-2xl border border-line bg-surface p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-soft">
                    @else
                        <div class="rounded-2xl border border-line bg-surface p-5 shadow-xs">
                    @endif
                            <div class="flex items-start justify-between gap-3">
                                <span class="flex size-11 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                    <x-icon :name="$card['icon']" :size="21" />
                                </span>
                                @if ($hasRoute)
                                    <x-icon name="arrow-up-right" :size="18" class="text-muted/50 transition group-hover:text-primary-600" />
                                @endif
                            </div>
                            <p class="mt-4 text-sm font-medium text-muted">{{ $card['label'] }}</p>
                            <div class="mt-1 flex items-end justify-between gap-2">
                                <p class="text-3xl font-semibold tracking-tight text-ink">{{ number_format($card['total'], 0, ',', '.') }}</p>
                                <p class="pb-1 text-xs text-muted">{{ number_format($card['active'], 0, ',', '.') }} aktif</p>
                            </div>
                    @if ($hasRoute)
                        </a>
                    @else
                        </div>
                    @endif
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6 xl:col-span-1" aria-labelledby="product-status-heading">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-secondary-50 text-secondary-600">
                        <x-icon name="badge-check" :size="20" />
                    </span>
                    <div>
                        <h2 id="product-status-heading" class="font-display text-base font-semibold text-ink">Status Produk</h2>
                        <p class="text-xs text-muted">Ketersediaan dan penanda produk.</p>
                    </div>
                </div>

                <dl class="mt-5 divide-y divide-line">
                    @foreach ($productMetrics as $metric)
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <dt class="flex items-center gap-2.5 text-sm text-ink">
                                <x-icon :name="$metric['icon']" :size="17" class="{{ $metric['class'] }}" />
                                {{ $metric['label'] }}
                            </dt>
                            <dd class="text-sm font-semibold text-ink">{{ number_format($metric['value'], 0, ',', '.') }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="rounded-2xl border border-line bg-surface shadow-xs xl:col-span-2" aria-labelledby="recent-products-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                            <x-icon name="package" :size="20" />
                        </span>
                        <div>
                            <h2 id="recent-products-heading" class="font-display text-base font-semibold text-ink">Produk Terbaru</h2>
                            <p class="text-xs text-muted">5 produk yang terakhir ditambahkan.</p>
                        </div>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('admin.products.index'))
                        <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-700 transition hover:text-primary-900">
                            Lihat semua
                            <x-icon name="arrow-right" :size="15" />
                        </a>
                    @endif
                </div>

                @if ($recentProducts->isEmpty())
                    <div class="p-5 sm:p-6">
                        <x-shared.empty-state icon="package" title="Belum ada produk" description="Produk yang ditambahkan akan muncul di sini." />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th scope="col">Produk</th>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-right">Ditambahkan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentProducts as $product)
                                    <tr>
                                        <td>
                                            <div class="flex items-center gap-3">
                                                <span class="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-line bg-primary-50 text-primary-500">
                                                    @if ($product->primaryImage)
                                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->primaryImage->image_path) }}" alt="{{ $product->primaryImage->alt_text ?: $product->name }}" class="size-full object-cover" loading="lazy">
                                                    @else
                                                        <x-icon name="flower-2" :size="19" />
                                                    @endif
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="max-w-56 truncate font-medium text-ink">{{ $product->name }}</p>
                                                    <p class="max-w-56 truncate text-xs text-muted">{{ $product->slug }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap text-sm text-muted">{{ $product->category?->name ?? '-' }}</td>
                                        <td>
                                            @if ($product->is_active)
                                                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                                            @else
                                                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap text-right text-sm text-muted">{{ $product->created_at?->format('d M Y') ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
