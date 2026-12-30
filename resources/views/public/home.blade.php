@extends('layouts.public')

@section('title', 'Beranda')

@section('meta_description', \App\Support\BusinessSettings::get('business_tagline', 'Rangkaian bunga & hadiah spesial dari dQueen Florist.'))

@section('content')
    @php
        $businessName = \App\Support\BusinessSettings::get('business_name', 'dQueen Florist');
        $businessTagline = \App\Support\BusinessSettings::get('business_tagline', 'Rangkaian Bunga & Hadiah Spesial');
        $businessDescription = \App\Support\BusinessSettings::get('business_description');
        $address = \App\Support\BusinessSettings::get('address');
        $operatingHours = \App\Support\BusinessSettings::get('operating_hours');
        $phone = \App\Support\BusinessSettings::get('phone');
        $email = \App\Support\BusinessSettings::get('email');
        $whatsappNumber = \App\Support\BusinessSettings::get('whatsapp_number');
        $mapsUrl = \App\Support\BusinessSettings::get('maps_url');
    @endphp

    {{-- Hero / Banner --}}
    @if ($banners->isNotEmpty())
        <section class="relative" aria-label="Banner promosi" x-data="{ active: 0, total: {{ $banners->count() }} }">
            @foreach ($banners as $index => $banner)
                <div
                    class="relative overflow-hidden"
                    x-show="active === {{ $index }}"
                    @if ($index > 0) style="display: none" @endif
                >
                    <div class="absolute inset-0">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path) }}"
                            alt="{{ $banner->title }}"
                            class="size-full object-cover"
                        >
                        <div class="absolute inset-0 bg-gradient-to-r from-primary-900/85 via-primary-900/65 to-primary-900/20" aria-hidden="true"></div>
                    </div>

                    <div class="relative mx-auto flex min-h-[420px] max-w-7xl items-center px-4 py-16 sm:min-h-[500px] sm:px-6 sm:py-24 lg:px-8">
                        <div class="max-w-2xl">
                            <p class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white ring-1 ring-inset ring-white/25 backdrop-blur">
                                <x-icon name="flower-2" :size="14" />
                                {{ $businessName }}
                            </p>
                            <h1 class="mt-5 font-display text-3xl font-semibold leading-tight text-white sm:text-5xl">
                                {{ $banner->title }}
                            </h1>
                            @if ($banner->subtitle)
                                <p class="mt-4 max-w-xl text-base leading-relaxed text-primary-50/90 sm:text-lg">
                                    {{ $banner->subtitle }}
                                </p>
                            @endif

                            <div class="mt-8 flex flex-wrap gap-3">
                                @if ($banner->button_label && $banner->button_link && \App\Support\SafeUrl::isSafeLink($banner->button_link))
                                    <x-shared.button :href="$banner->button_link" size="lg" icon="arrow-right" icon-position="right">
                                        {{ $banner->button_label }}
                                    </x-shared.button>
                                @endif
                                <x-shared.button :href="route('public.products.index')" variant="outline" size="lg" icon="package" class="border-white/40 bg-white/10 text-white hover:border-white/60 hover:bg-white/20">
                                    Lihat Produk
                                </x-shared.button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($banners->count() > 1)
                <div class="absolute inset-x-0 bottom-5 z-10 mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-2">
                        @foreach ($banners as $index => $banner)
                            <button
                                type="button"
                                @click="active = {{ $index }}"
                                class="h-2 rounded-full transition-all"
                                :class="active === {{ $index }} ? 'w-6 bg-white' : 'w-2 bg-white/50 hover:bg-white/75'"
                                :aria-current="active === {{ $index }} ? 'true' : 'false'"
                                aria-label="Tampilkan banner {{ $index + 1 }}"
                            ></button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="active = (active - 1 + total) % total"
                            class="flex size-9 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25"
                            aria-label="Banner sebelumnya"
                        >
                            <x-icon name="chevron-left" :size="18" />
                        </button>
                        <button
                            type="button"
                            @click="active = (active + 1) % total"
                            class="flex size-9 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25"
                            aria-label="Banner berikutnya"
                        >
                            <x-icon name="chevron-right" :size="18" />
                        </button>
                    </div>
                </div>
            @endif
        </section>
    @else
        <section class="relative overflow-hidden">
            <div class="pointer-events-none absolute -right-24 -top-24 size-80 rounded-full bg-primary-100/70 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 size-72 rounded-full bg-secondary-100/70 blur-3xl" aria-hidden="true"></div>

            <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                <div class="max-w-2xl">
                    <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                        <x-icon name="flower-2" :size="14" />
                        {{ $businessName }}
                    </p>
                    <h1 class="mt-5 font-display text-3xl font-semibold leading-tight text-primary-900 sm:text-5xl">
                        {{ $businessTagline }}
                    </h1>
                    <p class="mt-4 text-base leading-relaxed text-muted sm:text-lg">
                        {{ $businessDescription ?: 'Rangkaian bunga dan hadiah spesial yang dirangkai dengan sepenuh hati untuk setiap momen berharga Anda.' }}
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        <x-shared.button :href="route('public.products.index')" icon="arrow-right" icon-position="right">
                            Lihat Produk
                        </x-shared.button>
                        <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">
                            Hubungi Kami
                        </x-shared.button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Ringkasan profil usaha --}}
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <div class="grid gap-6 overflow-hidden rounded-3xl border border-line bg-surface p-6 shadow-xs sm:p-8 lg:grid-cols-3 lg:items-center">
            <div class="lg:col-span-2">
                <p class="inline-flex items-center gap-1.5 rounded-full bg-secondary-50 px-3 py-1 text-xs font-semibold text-secondary-700">
                    <x-icon name="sparkles" :size="14" />
                    Tentang Kami
                </p>
                <h2 class="mt-3 font-display text-2xl font-semibold text-primary-900 sm:text-3xl">{{ $businessName }}</h2>
                <p class="mt-3 max-w-3xl text-sm leading-relaxed text-muted sm:text-base">
                    {{ $businessDescription ?: 'Rangkaian bunga segar, buket, dekorasi, dan hadiah spesial untuk setiap momen berharga Anda.' }}
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-shared.button :href="route('public.profile')" variant="outline" icon="building-2">
                        Selengkapnya Tentang Kami
                    </x-shared.button>
                    @if ($whatsappUrl)
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-secondary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-secondary-700"
                        >
                            <x-brand-icon name="whatsapp" :size="17" />
                            <span>Chat WhatsApp</span>
                        </a>
                    @endif
                </div>
            </div>
            <dl class="grid gap-3 rounded-2xl bg-background/70 p-4 text-sm">
                @if ($address)
                    <div class="flex items-start gap-2.5">
                        <x-icon name="map-pin" :size="18" class="mt-0.5 text-primary-600" />
                        <div>
                            <dt class="font-medium text-ink">Alamat</dt>
                            <dd class="mt-0.5 text-muted">{{ $address }}</dd>
                        </div>
                    </div>
                @endif
                @if ($operatingHours)
                    <div class="flex items-start gap-2.5">
                        <x-icon name="clock" :size="18" class="mt-0.5 text-primary-600" />
                        <div>
                            <dt class="font-medium text-ink">Jam Operasional</dt>
                            <dd class="mt-0.5 whitespace-pre-line text-muted">{{ $operatingHours }}</dd>
                        </div>
                    </div>
                @endif
                @if (($phone || $email) && ! $address && ! $operatingHours)
                    <div class="flex items-start gap-2.5">
                        <x-icon name="phone" :size="18" class="mt-0.5 text-primary-600" />
                        <div>
                            <dt class="font-medium text-ink">Kontak</dt>
                            <dd class="mt-0.5 text-muted">{{ $phone ?: $email }}</dd>
                        </div>
                    </div>
                @endif
                @if (! $address && ! $operatingHours && ! $phone && ! $email)
                    <p class="text-muted">Informasi kontak belum diatur.</p>
                @endif
            </dl>
        </div>
    </section>

    {{-- Kategori --}}
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8" aria-labelledby="home-categories-heading">
        <x-public.section-heading
            eyebrow="Kategori"
            title="Pilih Kategori Bunga"
            description="Temukan rangkaian bunga sesuai kebutuhan dan momen Anda."
            :href="route('public.categories.index')"
            link-label="Semua kategori"
        />

        @if ($categories->isEmpty())
            <div class="mt-6">
                <x-shared.empty-state
                    icon="tags"
                    title="Belum ada kategori aktif"
                    description="Kategori produk akan segera hadir. Silakan kembali lagi nanti."
                />
            </div>
        @else
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('public.categories.show', $category->slug) }}"
                        class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-xs transition duration-200 hover:-translate-y-0.5 hover:shadow-soft"
                    >
                        <span class="relative block aspect-[4/3] overflow-hidden bg-primary-50">
                            @if ($category->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($category->image_path) }}"
                                    alt="{{ $category->name }}"
                                    class="size-full object-cover transition duration-500 group-hover:scale-105"
                                    loading="lazy"
                                >
                            @else
                                <span class="flex size-full items-center justify-center text-primary-300">
                                    <x-icon name="flower-2" :size="36" />
                                </span>
                            @endif
                        </span>
                        <span class="flex flex-1 flex-col p-4">
                            <span class="font-display text-base font-semibold text-ink transition group-hover:text-primary-700">{{ $category->name }}</span>
                            <span class="mt-1 text-xs text-muted">{{ $category->products_count }} produk aktif</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Produk unggulan / populer / bestseller --}}
    @php
        $productSections = [
            ['heading' => 'Produk Unggulan', 'eyebrow' => 'Pilihan', 'items' => $featuredProducts, 'flag' => 'featured', 'description' => 'Rangkaian terbaik yang paling kami rekomendasikan untuk Anda.'],
            ['heading' => 'Produk Populer', 'eyebrow' => 'Favorit', 'items' => $popularProducts, 'flag' => 'popular', 'description' => 'Produk yang paling sering dipilih pelanggan dQueen Florist.'],
            ['heading' => 'Produk Bestseller', 'eyebrow' => 'Terlaris', 'items' => $bestsellerProducts, 'flag' => 'bestseller', 'description' => 'Rangkaian terlaris dengan kualitas dan keindahan terbaik.'],
        ];
        $hasAnyProduct = $featuredProducts->isNotEmpty() || $popularProducts->isNotEmpty() || $bestsellerProducts->isNotEmpty();
    @endphp

    @if (! $hasAnyProduct)
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8" aria-labelledby="home-products-heading">
            <x-public.section-heading
                eyebrow="Produk"
                title="Koleksi Bunga Kami"
                :href="route('public.products.index')"
                link-label="Semua produk"
            />
            <div class="mt-6">
                <x-shared.empty-state
                    icon="package"
                    title="Belum ada produk aktif"
                    description="Koleksi produk sedang disiapkan. Hubungi kami untuk informasi rangkaian terbaru."
                >
                    <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
                </x-shared.empty-state>
            </div>
        </section>
    @endif

    @foreach ($productSections as $section)
        @if ($section['items']->isNotEmpty())
            <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
                <x-public.section-heading
                    :eyebrow="$section['eyebrow']"
                    :title="$section['heading']"
                    :description="$section['description']"
                    :href="route('public.products.index', ['flag' => $section['flag']])"
                    link-label="Lihat semua"
                />
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($section['items'] as $product)
                        <x-public.product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    {{-- Katalog --}}
    @if ($catalogs->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
            <x-public.section-heading
                eyebrow="Katalog"
                title="Katalog PDF Terbaru"
                description="Lihat pratinjau atau unduh katalog untuk referensi rangkaian pilihan."
                :href="route('public.catalogs.index')"
                link-label="Semua katalog"
            />
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($catalogs as $catalog)
                    <x-public.catalog-card :catalog="$catalog" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Galeri --}}
    @if ($galleryItems->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
            <x-public.section-heading
                eyebrow="Galeri"
                title="Momen & Kreasi Kami"
                description="Dokumentasi rangkaian dan kegiatan dQueen Florist."
                :href="route('public.gallery')"
                link-label="Lihat galeri"
            />
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($galleryItems as $item)
                    <a href="{{ route('public.gallery') }}" class="group relative block aspect-[4/3] overflow-hidden rounded-2xl bg-primary-50" aria-label="Lihat galeri: {{ $item->title }}">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}"
                            alt="{{ $item->title }}"
                            class="size-full object-cover transition duration-500 group-hover:scale-105"
                            loading="lazy"
                        >
                        <span class="absolute inset-0 bg-gradient-to-t from-primary-900/70 via-primary-900/10 to-transparent" aria-hidden="true"></span>
                        <span class="absolute inset-x-0 bottom-0 p-3 text-sm font-semibold text-white">{{ $item->title }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Mitra --}}
    @if ($partners->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
            <x-public.section-heading
                eyebrow="Mitra"
                title="Bermitra dengan Kami"
                description="Kami bekerja sama dengan mitra terpercaya untuk memberikan yang terbaik."
                :href="route('public.partners')"
                link-label="Semua mitra"
            />
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($partners as $partner)
                    <div class="flex flex-col items-center rounded-2xl border border-line bg-surface p-5 text-center shadow-xs">
                        @if ($partner->logo_path)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($partner->logo_path) }}"
                                alt="Logo {{ $partner->name }}"
                                class="h-16 w-full object-contain"
                                loading="lazy"
                            >
                        @else
                            <span class="flex h-16 items-center justify-center text-primary-300">
                                <x-icon name="handshake" :size="34" />
                            </span>
                        @endif
                        <p class="mt-3 text-sm font-semibold text-ink">{{ $partner->name }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- FAQ --}}
    @if ($faqs->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
            <x-public.section-heading
                eyebrow="FAQ"
                title="Pertanyaan yang Sering Diajukan"
                description="Temukan jawaban singkat atas pertanyaan umum seputar layanan kami."
                :href="route('public.faq')"
                link-label="Semua FAQ"
            />
            <div class="mt-6 grid gap-4 lg:grid-cols-2" x-data="{ open: null }">
                @foreach ($faqs as $faq)
                    <div class="rounded-2xl border border-line bg-surface shadow-xs">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
                            aria-expanded="false"
                            @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                            :aria-expanded="(open === {{ $loop->index }}).toString()"
                            aria-controls="home-faq-answer-{{ $loop->index }}"
                        >
                            <span class="font-medium text-ink">{{ $faq->question }}</span>
                            <x-icon name="chevron-down" :size="18" class="shrink-0 text-muted transition" x-bind:class="open === {{ $loop->index }} ? 'rotate-180' : ''" />
                        </button>
                        <div
                            id="home-faq-answer-{{ $loop->index }}"
                            class="border-t border-line px-5 py-4"
                            x-show="open === {{ $loop->index }}"
                            x-cloak
                        >
                            <p class="whitespace-pre-line text-sm leading-relaxed text-muted">{{ $faq->answer }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Kontak & CTA WhatsApp --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl bg-primary-900 px-6 py-10 text-primary-50 sm:px-10">
            <div class="grid gap-8 lg:grid-cols-3 lg:items-center">
                <div class="lg:col-span-2">
                    <p class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-primary-100">
                        <x-icon name="message-circle" :size="14" />
                        Hubungi Kami
                    </p>
                    <h2 class="mt-3 font-display text-2xl font-semibold text-white sm:text-3xl">
                        Punya pertanyaan atau ingin memesan rangkaian?
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-primary-100/80">
                        Tim dQueen Florist siap membantu Anda memilih rangkaian yang tepat untuk setiap momen berharga.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-primary-800 shadow-xs transition hover:bg-primary-50"
                            >
                                <x-brand-icon name="whatsapp" :size="17" />
                                <span>Chat via WhatsApp</span>
                            </a>
                        @endif
                        <x-shared.button :href="route('public.contact')" variant="outline" icon="map-pin" class="border-white/30 bg-white/10 text-white hover:border-white/50 hover:bg-white/20">
                            Lihat Halaman Kontak
                        </x-shared.button>
                    </div>
                </div>

                <ul class="space-y-3 text-sm text-primary-100/90">
                    @if ($address)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="map-pin" :size="17" class="mt-0.5 text-primary-200" />
                            <span>{{ $address }}</span>
                        </li>
                    @endif
                    @if ($operatingHours)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="clock" :size="17" class="mt-0.5 text-primary-200" />
                            <span class="whitespace-pre-line">{{ $operatingHours }}</span>
                        </li>
                    @endif
                    @if ($phone)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="phone" :size="17" class="mt-0.5 text-primary-200" />
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="transition hover:text-white">{{ $phone }}</a>
                        </li>
                    @endif
                    @if ($email)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="mail" :size="17" class="mt-0.5 text-primary-200" />
                            <a href="mailto:{{ $email }}" class="transition hover:text-white">{{ $email }}</a>
                        </li>
                    @endif
                    @if ($mapsUrl && \App\Support\SafeUrl::isHttpUrl($mapsUrl))
                        <li>
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 font-medium text-primary-100 transition hover:text-white">
                                <x-icon name="map" :size="16" />
                                Buka di Google Maps
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </section>
@endsection
