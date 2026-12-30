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
    $instagramUrl = \App\Support\BusinessSettings::get('instagram_url');
    $facebookUrl = \App\Support\BusinessSettings::get('facebook_url');
    $tiktokUrl = \App\Support\BusinessSettings::get('tiktok_url');

    $navItems = [
        ['route' => 'home', 'label' => 'Beranda'],
        ['route' => 'public.profile', 'label' => 'Profil'],
        ['route' => 'public.categories.index', 'label' => 'Kategori'],
        ['route' => 'public.products.index', 'label' => 'Produk'],
        ['route' => 'public.catalogs.index', 'label' => 'Katalog'],
        ['route' => 'public.gallery', 'label' => 'Galeri'],
        ['route' => 'public.partners', 'label' => 'Mitra'],
        ['route' => 'public.faq', 'label' => 'FAQ'],
        ['route' => 'public.contact', 'label' => 'Kontak'],
    ];

    $availableNavItems = array_values(array_filter($navItems, fn (array $item) => \Illuminate\Support\Facades\Route::has($item['route'])));

    $isNavActive = function (string $routeName): bool {
        if (request()->routeIs($routeName)) {
            return true;
        }

        if (str_ends_with($routeName, '.index')) {
            return request()->routeIs(\Illuminate\Support\Str::beforeLast($routeName, '.').'.*');
        }

        return false;
    };

    $socialLinks = array_filter([
        ['label' => 'Instagram', 'icon' => 'instagram', 'url' => $instagramUrl],
        ['label' => 'Facebook', 'icon' => 'facebook', 'url' => $facebookUrl],
        ['label' => 'TikTok', 'icon' => 'tiktok', 'url' => $tiktokUrl],
    ], fn (array $social) => filled($social['url']) && \App\Support\SafeUrl::isHttpUrl($social['url']));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title') @yield('title') — @endif{{ $businessName }}</title>
    <meta name="description" content="@yield('meta_description', $businessTagline)">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-ink antialiased" x-data="{ mobileMenuOpen: false }" @keydown.escape.window="mobileMenuOpen = false">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-primary-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten
    </a>

    <header class="sticky top-0 z-40 border-b border-line bg-surface/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ Route::has('home') ? route('home') : url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary-600 text-white">
                    <x-icon name="flower-2" :size="20" />
                </span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display text-lg font-semibold text-primary-900">{{ $businessName }}</span>
                </span>
            </a>

            @if (count($availableNavItems) > 0)
                <nav class="hidden items-center gap-0.5 lg:flex" aria-label="Navigasi Utama">
                    @foreach ($availableNavItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="rounded-lg px-3 py-2 text-sm font-medium transition {{ $isNavActive($item['route']) ? 'bg-primary-50 text-primary-700' : 'text-ink/80 hover:bg-primary-50 hover:text-primary-700' }}"
                            @if ($isNavActive($item['route'])) aria-current="page" @endif
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <button
                    type="button"
                    @click="mobileMenuOpen = ! mobileMenuOpen"
                    class="rounded-lg p-2 text-muted transition hover:bg-primary-50 hover:text-ink lg:hidden"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="public-mobile-menu"
                    aria-label="Buka menu navigasi"
                >
                    <x-icon name="menu" :size="22" />
                </button>
            @endif
        </div>

        @if (count($availableNavItems) > 0)
            <nav id="public-mobile-menu" x-show="mobileMenuOpen" x-cloak x-transition class="border-t border-line bg-surface px-4 py-3 lg:hidden" aria-label="Navigasi Mobile">
                <div class="grid gap-1 sm:grid-cols-2">
                    @foreach ($availableNavItems as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            class="rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isNavActive($item['route']) ? 'bg-primary-50 text-primary-700' : 'text-ink/80 hover:bg-primary-50 hover:text-primary-700' }}"
                            @if ($isNavActive($item['route'])) aria-current="page" @endif
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    <main id="main-content">
        @yield('content')
    </main>

    <footer class="mt-16 bg-primary-900 text-primary-100">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-3 lg:px-8">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-white/10 text-primary-100">
                        <x-icon name="flower-2" :size="22" />
                    </span>
                    <span class="font-display text-xl font-semibold text-white">{{ $businessName }}</span>
                </div>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-primary-100/75">
                    {{ $businessDescription ?? $businessTagline }}
                </p>
                @if (count($socialLinks) > 0)
                    <div class="mt-5 flex items-center gap-2">
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="flex size-9 items-center justify-center rounded-lg bg-white/10 text-primary-100 transition hover:bg-white/20 hover:text-white" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}">
                                <x-brand-icon :name="$social['icon']" :size="18" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-primary-200/70">Jelajahi</h2>
                <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm">
                    @forelse ($availableNavItems as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" class="text-primary-100/80 transition hover:text-white">{{ $item['label'] }}</a>
                        </li>
                    @empty
                        <li class="col-span-2 text-primary-100/60">Halaman sedang disiapkan.</li>
                    @endforelse
                </ul>
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-primary-200/70">Kontak</h2>
                <ul class="mt-4 space-y-3 text-sm text-primary-100/80">
                    @if ($address)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="map-pin" :size="16" class="mt-0.5 text-primary-200" />
                            <span>{{ $address }}</span>
                        </li>
                    @endif
                    @if ($operatingHours)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="clock" :size="16" class="mt-0.5 text-primary-200" />
                            <span class="whitespace-pre-line">{{ $operatingHours }}</span>
                        </li>
                    @endif
                    @if ($phone)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="phone" :size="16" class="mt-0.5 text-primary-200" />
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="transition hover:text-white">{{ $phone }}</a>
                        </li>
                    @endif
                    @if ($email)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="mail" :size="16" class="mt-0.5 text-primary-200" />
                            <a href="mailto:{{ $email }}" class="transition hover:text-white">{{ $email }}</a>
                        </li>
                    @endif
                    @if ($whatsappNumber)
                        <li class="flex items-start gap-2.5">
                            <x-brand-icon name="whatsapp" :size="16" class="mt-0.5 text-primary-200" />
                            <span>WhatsApp: {{ $whatsappNumber }}</span>
                        </li>
                    @endif
                    @if (! $address && ! $operatingHours && ! $phone && ! $email && ! $whatsappNumber)
                        <li class="text-primary-100/60">Informasi kontak belum diatur.</li>
                    @endif
                </ul>
                @if ($mapsUrl)
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-primary-200 transition hover:text-white">
                        <x-icon name="map" :size="15" />
                        Lihat lokasi
                    </a>
                @endif
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-primary-200/70 sm:flex-row sm:px-6 lg:px-8">
                <p>&copy; {{ date('Y') }} {{ $businessName }}. Hak cipta dilindungi.</p>
                @if (Route::has('admin.login'))
                    <a href="{{ route('admin.login') }}" class="transition hover:text-white">Panel Admin</a>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
