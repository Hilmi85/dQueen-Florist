@extends('layouts.public')

@section('title', 'Profil')

@section('meta_description', \App\Support\BusinessSettings::get('business_description', \App\Support\BusinessSettings::get('business_tagline', 'Profil dQueen Florist.')))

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
        $mapsUrl = $mapsUrl && \App\Support\SafeUrl::isHttpUrl($mapsUrl) ? $mapsUrl : null;

        $socialLinks = array_filter([
            ['label' => 'Instagram', 'icon' => 'instagram', 'url' => \App\Support\BusinessSettings::get('instagram_url')],
            ['label' => 'Facebook', 'icon' => 'facebook', 'url' => \App\Support\BusinessSettings::get('facebook_url')],
            ['label' => 'TikTok', 'icon' => 'tiktok', 'url' => \App\Support\BusinessSettings::get('tiktok_url')],
        ], fn (array $social) => filled($social['url']) && \App\Support\SafeUrl::isHttpUrl($social['url']));
    @endphp

    <section class="relative overflow-hidden border-b border-line bg-surface">
        <div class="pointer-events-none absolute -right-24 -top-24 size-80 rounded-full bg-primary-100/70 blur-3xl" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Profil</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="building-2" :size="14" />
                Profil Usaha
            </p>
            <h1 class="mt-4 max-w-3xl font-display text-3xl font-semibold leading-tight text-primary-900 sm:text-4xl">
                {{ $businessName }}
            </h1>
            <p class="mt-3 text-base font-medium text-primary-700 sm:text-lg">{{ $businessTagline }}</p>
            <p class="mt-4 max-w-3xl text-sm leading-relaxed text-muted sm:text-base">
                {{ $businessDescription ?: 'Rangkaian bunga segar, buket, dekorasi, dan hadiah spesial untuk setiap momen berharga Anda.' }}
            </p>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-3 lg:px-8">
        <div class="space-y-6 lg:col-span-2">
            <article class="rounded-2xl border border-line bg-surface p-6 shadow-xs sm:p-8">
                <x-public.section-heading
                    eyebrow="Tentang Kami"
                    title="Cerita & Layanan {{ $businessName }}"
                />
                <div class="mt-4 space-y-4 text-sm leading-relaxed text-muted sm:text-base">
                    <p class="whitespace-pre-line">
                        {{ $businessDescription ?: 'dQueen Florist menyediakan rangkaian bunga segar, buket, dekorasi, dan hadiah spesial yang dirangkai dengan sepenuh hati untuk setiap momen berharga Anda.' }}
                    </p>
                    <p>
                        Kami melayani pemesanan rangkaian bunga dan hadiah untuk berbagai acara seperti ulang tahun, pernikahan, wisuda, ucapan selamat, dan momen spesial lainnya. Silakan jelajahi koleksi kami atau hubungi kami langsung melalui WhatsApp untuk konsultasi dan pemesanan.
                    </p>
                </div>
                <div class="mt-6 flex flex-wrap gap-3">
                    <x-shared.button :href="route('public.products.index')" icon="flower-2">
                        Lihat Koleksi Produk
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
            </article>

            <article class="rounded-2xl border border-line bg-surface p-6 shadow-xs sm:p-8">
                <h2 class="font-display text-xl font-semibold text-primary-900">Informasi Usaha</h2>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                            <x-icon name="map-pin" :size="19" />
                        </span>
                        <div>
                            <dt class="text-sm font-semibold text-ink">Alamat</dt>
                            <dd class="mt-1 text-sm leading-relaxed text-muted">{{ $address ?: 'Alamat belum diatur.' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                            <x-icon name="clock" :size="19" />
                        </span>
                        <div>
                            <dt class="text-sm font-semibold text-ink">Jam Operasional</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-muted">{{ $operatingHours ?: 'Jam operasional belum diatur.' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                            <x-icon name="phone" :size="19" />
                        </span>
                        <div>
                            <dt class="text-sm font-semibold text-ink">Telepon</dt>
                            <dd class="mt-1 text-sm leading-relaxed text-muted">
                                @if ($phone)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="transition hover:text-primary-700">{{ $phone }}</a>
                                @else
                                    Nomor telepon belum diatur.
                                @endif
                            </dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                            <x-icon name="mail" :size="19" />
                        </span>
                        <div>
                            <dt class="text-sm font-semibold text-ink">Email</dt>
                            <dd class="mt-1 break-all text-sm leading-relaxed text-muted">
                                @if ($email)
                                    <a href="mailto:{{ $email }}" class="transition hover:text-primary-700">{{ $email }}</a>
                                @else
                                    Email belum diatur.
                                @endif
                            </dd>
                        </div>
                    </div>
                </dl>
            </article>
        </div>

        <aside class="space-y-6">
            <div class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                <h2 class="font-display text-lg font-semibold text-primary-900">Hubungi Kami</h2>
                <p class="mt-2 text-sm leading-relaxed text-muted">
                    Butuh bantuan memilih rangkaian atau ingin melakukan pemesanan? Tim kami siap membantu melalui WhatsApp.
                </p>
                @if ($whatsappNumber)
                    <p class="mt-4 flex items-center gap-2 text-sm font-medium text-ink">
                        <x-brand-icon name="whatsapp" :size="18" class="text-secondary-600" />
                        <span>{{ $whatsappNumber }}</span>
                    </p>
                @endif
                <div class="mt-5 grid gap-2.5">
                    @if ($whatsappUrl)
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-secondary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-secondary-700"
                        >
                            <x-brand-icon name="whatsapp" :size="17" />
                            <span>Chat via WhatsApp</span>
                        </a>
                    @else
                        <p class="rounded-lg bg-primary-50 px-3 py-2 text-xs leading-relaxed text-primary-800">
                            Nomor WhatsApp belum tersedia. Silakan hubungi kami melalui telepon atau email yang tertera.
                        </p>
                    @endif
                    <x-shared.button :href="route('public.contact')" variant="outline" icon="map-pin" class="w-full">
                        Halaman Kontak &amp; Lokasi
                    </x-shared.button>
                </div>
                @if ($mapsUrl)
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary-700 transition hover:text-primary-900">
                        <x-icon name="map" :size="16" />
                        Buka lokasi di Google Maps
                    </a>
                @endif
            </div>

            @if (count($socialLinks) > 0)
                <div class="rounded-2xl border border-line bg-surface p-6 shadow-xs">
                    <h2 class="font-display text-lg font-semibold text-primary-900">Media Sosial</h2>
                    <p class="mt-2 text-sm text-muted">Ikuti kabar dan koleksi terbaru kami.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($socialLinks as $social)
                            <a
                                href="{{ $social['url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-sm font-medium text-ink transition hover:border-primary-200 hover:bg-primary-50 hover:text-primary-700"
                                aria-label="{{ $social['label'] }} {{ $businessName }}"
                            >
                                <x-brand-icon :name="$social['icon']" :size="17" />
                                <span>{{ $social['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>
    </section>
@endsection
