@extends('layouts.public')

@section('title', 'Kontak')

@section('meta_description', 'Alamat, jam operasional, kontak, dan lokasi dQueen Florist.')

@section('content')
    @php
        $businessName = \App\Support\BusinessSettings::get('business_name', 'dQueen Florist');
        $businessTagline = \App\Support\BusinessSettings::get('business_tagline', 'Rangkaian Bunga & Hadiah Spesial');
        $address = \App\Support\BusinessSettings::get('address');
        $operatingHours = \App\Support\BusinessSettings::get('operating_hours');
        $phone = \App\Support\BusinessSettings::get('phone');
        $email = \App\Support\BusinessSettings::get('email');
        $whatsappNumber = \App\Support\BusinessSettings::get('whatsapp_number');
        $mapsUrl = \App\Support\BusinessSettings::get('maps_url');
        $mapsUrl = $mapsUrl && \App\Support\SafeUrl::isHttpUrl($mapsUrl) ? $mapsUrl : null;

        $socialLinks = array_filter([
            ['label' => 'Instagram', 'icon' => 'instagram', 'url' => \App\Support\BusinessSettings::get('instagram_url')],
            ['label' => 'Facebook', 'icon' => 'facebook', 'url' => \App\Support\BusinessSettings::get('facebook_url')],
            ['label' => 'TikTok', 'icon' => 'tiktok', 'url' => \App\Support\BusinessSettings::get('tiktok_url')],
        ], fn (array $social) => filled($social['url']) && \App\Support\SafeUrl::isHttpUrl($social['url']));

        $hasAnyContact = $address || $operatingHours || $phone || $email || $whatsappNumber;
    @endphp

    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Kontak</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="message-circle" :size="14" />
                Kontak &amp; Lokasi
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Hubungi {{ $businessName }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                {{ $businessTagline }}. Kunjungi lokasi kami atau hubungi melalui kontak di bawah ini.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @if (! $hasAnyContact)
                    <x-shared.empty-state
                        icon="map-pin"
                        title="Informasi kontak belum diatur."
                        description="Admin belum mengatur informasi kontak usaha. Silakan kembali lagi nanti."
                    />
                @else
                    <div class="grid gap-5 sm:grid-cols-2">
                        <article class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                    <x-icon name="map-pin" :size="19" />
                                </span>
                                <h2 class="font-display text-lg font-semibold text-primary-900">Alamat</h2>
                            </div>
                            <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-muted">
                                {{ $address ?: 'Alamat belum diatur.' }}
                            </p>
                            @if ($mapsUrl)
                                <a
                                    href="{{ $mapsUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary-700 transition hover:text-primary-900"
                                >
                                    <x-icon name="map" :size="16" />
                                    Buka di Google Maps
                                    <x-icon name="external-link" :size="14" />
                                </a>
                            @endif
                        </article>

                        <article class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                    <x-icon name="clock" :size="19" />
                                </span>
                                <h2 class="font-display text-lg font-semibold text-primary-900">Jam Operasional</h2>
                            </div>
                            <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-muted">
                                {{ $operatingHours ?: 'Jam operasional belum diatur.' }}
                            </p>
                        </article>

                        <article class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                    <x-icon name="phone" :size="19" />
                                </span>
                                <h2 class="font-display text-lg font-semibold text-primary-900">Telepon &amp; Email</h2>
                            </div>
                            <ul class="mt-4 space-y-3 text-sm leading-relaxed text-muted">
                                <li class="flex items-start gap-2.5">
                                    <x-icon name="phone" :size="16" class="mt-0.5 text-primary-500" />
                                    @if ($phone)
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="transition hover:text-primary-700">{{ $phone }}</a>
                                    @else
                                        <span>Nomor telepon belum diatur.</span>
                                    @endif
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <x-icon name="mail" :size="16" class="mt-0.5 text-primary-500" />
                                    @if ($email)
                                        <a href="mailto:{{ $email }}" class="break-all transition hover:text-primary-700">{{ $email }}</a>
                                    @else
                                        <span>Email belum diatur.</span>
                                    @endif
                                </li>
                            </ul>
                        </article>

                        <article class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                    <x-brand-icon name="whatsapp" :size="19" />
                                </span>
                                <h2 class="font-display text-lg font-semibold text-primary-900">WhatsApp</h2>
                            </div>
                            <p class="mt-4 text-sm leading-relaxed text-muted">
                                @if ($whatsappNumber)
                                    Nomor WhatsApp: <span class="font-medium text-ink">{{ $whatsappNumber }}</span>
                                @else
                                    Nomor WhatsApp belum diatur.
                                @endif
                            </p>
                            @if ($whatsappUrl)
                                <p class="mt-2 text-xs leading-relaxed text-muted">Tombol di samping akan membuka percakapan dengan pesan awal yang sopan.</p>
                            @endif
                        </article>
                    </div>
                @endif

                <div class="rounded-2xl border border-line bg-surface p-6 shadow-xs sm:p-8">
                    <h2 class="font-display text-xl font-semibold text-primary-900">Kunjungi Lokasi Kami</h2>
                    @if ($address)
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-muted">{{ $address }}</p>
                    @else
                        <p class="mt-2 text-sm leading-relaxed text-muted">Alamat usaha belum diatur.</p>
                    @endif
                    @if ($mapsUrl)
                        <p class="mt-4 text-sm leading-relaxed text-muted">
                            Klik tautan berikut untuk membuka lokasi kami di Google Maps:
                        </p>
                        <div class="mt-3">
                            <x-shared.button :href="$mapsUrl" target="_blank" rel="noopener noreferrer" variant="outline" icon="map">
                                Lihat Lokasi di Google Maps
                            </x-shared.button>
                        </div>
                    @else
                        <p class="mt-4 text-sm leading-relaxed text-muted">Tautan peta belum tersedia.</p>
                    @endif
                </div>
            </div>

            <aside class="space-y-6">
                <div class="rounded-2xl bg-primary-900 p-6 text-primary-50 shadow-soft sm:p-7">
                    <h2 class="font-display text-xl font-semibold text-white">Butuh bantuan cepat?</h2>
                    <p class="mt-2 text-sm leading-relaxed text-primary-100/80">
                        Sampaikan kebutuhan rangkaian Anda kepada kami melalui WhatsApp. Kami akan membantu memilih dan menginformasikan harga terbaru.
                    </p>
                    <div class="mt-5">
                        @if ($whatsappUrl)
                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-primary-800 shadow-xs transition hover:bg-primary-50"
                            >
                                <x-brand-icon name="whatsapp" :size="17" />
                                <span>Chat via WhatsApp</span>
                            </a>
                        @else
                            <p class="rounded-lg bg-white/10 px-3 py-2 text-xs leading-relaxed text-primary-100/80">
                                Nomor WhatsApp belum tersedia. Silakan gunakan telepon atau email yang tertera.
                            </p>
                        @endif
                    </div>
                </div>

                @if (count($socialLinks) > 0)
                    <div class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                        <h2 class="font-display text-lg font-semibold text-primary-900">Media Sosial</h2>
                        <ul class="mt-4 space-y-2.5">
                            @foreach ($socialLinks as $social)
                                <li>
                                    <a
                                        href="{{ $social['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2.5 text-sm font-medium text-ink transition hover:border-primary-200 hover:bg-primary-50 hover:text-primary-700"
                                        aria-label="{{ $social['label'] }} {{ $businessName }}"
                                    >
                                        <span class="inline-flex items-center gap-2">
                                            <x-brand-icon :name="$social['icon']" :size="17" />
                                            {{ $social['label'] }}
                                        </span>
                                        <x-icon name="external-link" :size="15" class="text-muted" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                    <h2 class="font-display text-lg font-semibold text-primary-900">Jelajahi Koleksi</h2>
                    <p class="mt-2 text-sm leading-relaxed text-muted">Lihat rangkaian pilihan kami sebelum menghubungi.</p>
                    <div class="mt-4 grid gap-2.5">
                        <x-shared.button :href="route('public.products.index')" variant="outline" icon="flower-2" class="w-full">
                            Lihat Produk
                        </x-shared.button>
                        <x-shared.button :href="route('public.catalogs.index')" variant="outline" icon="book-open" class="w-full">
                            Lihat Katalog PDF
                        </x-shared.button>
                    </div>
                </div>
            </aside>
        </div>
    </section>
@endsection
