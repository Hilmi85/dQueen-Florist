@php
    $adminUser = auth()->user();
    $adminInitial = $adminUser ? mb_strtoupper(mb_substr($adminUser->name, 0, 1)) : 'A';

    $navGroups = [
        'Utama' => [
            ['route' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'label' => 'Dashboard', 'active' => request()->routeIs('admin.dashboard')],
        ],
        'Katalog & Konten' => [
            ['route' => 'admin.categories.index', 'icon' => 'tags', 'label' => 'Kategori', 'active' => request()->routeIs('admin.categories.*')],
            ['route' => 'admin.products.index', 'icon' => 'package', 'label' => 'Produk', 'active' => request()->routeIs('admin.products.*')],
            ['route' => 'admin.catalogs.index', 'icon' => 'book-open', 'label' => 'Katalog', 'active' => request()->routeIs('admin.catalogs.*')],
            ['route' => 'admin.banners.index', 'icon' => 'image', 'label' => 'Banner', 'active' => request()->routeIs('admin.banners.*')],
            ['route' => 'admin.gallery.index', 'icon' => 'images', 'label' => 'Galeri', 'active' => request()->routeIs('admin.gallery.*')],
            ['route' => 'admin.partners.index', 'icon' => 'handshake', 'label' => 'Mitra', 'active' => request()->routeIs('admin.partners.*')],
            ['route' => 'admin.faqs.index', 'icon' => 'circle-help', 'label' => 'FAQ', 'active' => request()->routeIs('admin.faqs.*')],
        ],
        'Pengaturan' => [
            ['route' => 'admin.business-settings.index', 'icon' => 'settings', 'label' => 'Pengaturan Usaha', 'active' => request()->routeIs('admin.business-settings.*')],
            ['route' => 'admin.profile.edit', 'icon' => 'user-round', 'label' => 'Profil Admin', 'active' => request()->routeIs('admin.profile.*')],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'dQueen Florist') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-ink antialiased" x-data="{ sidebarOpen: false, userMenuOpen: false }" @keydown.escape.window="sidebarOpen = false; userMenuOpen = false">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-primary-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Lewati ke konten
    </a>

    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-ink/50 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col bg-primary-900 text-white shadow-xl transition-transform duration-200 ease-out lg:w-64 lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        aria-label="Sidebar Admin"
    >
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-white/10 px-5">
            <a href="{{ \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-primary-100">
                    <x-icon name="flower-2" :size="20" />
                </span>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display text-base font-semibold">dQueen Florist</span>
                    <span class="block text-[10px] font-medium uppercase tracking-[0.18em] text-primary-200/70">Admin Panel</span>
                </span>
            </a>
            <button type="button" @click="sidebarOpen = false" class="rounded-lg p-1.5 text-primary-200 transition hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <x-icon name="x" :size="20" />
            </button>
        </div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Navigasi Admin">
            @foreach ($navGroups as $groupLabel => $items)
                <div>
                    <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-primary-200/60">{{ $groupLabel }}</p>
                    <div class="space-y-1">
                        @foreach ($items as $item)
                            @if (\Illuminate\Support\Facades\Route::has($item['route']))
                                <x-admin.nav-link :route="$item['route']" :icon="$item['icon']" :active="$item['active']">
                                    {{ $item['label'] }}
                                </x-admin.nav-link>
                            @else
                                <span class="flex cursor-not-allowed items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-primary-200/40" title="Tersedia pada tahap berikutnya">
                                    <x-icon :name="$item['icon']" :size="18" />
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    <span class="ml-auto rounded-full bg-white/5 px-1.5 py-0.5 text-[9px] uppercase tracking-wide">Soon</span>
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        @auth
            <div class="shrink-0 border-t border-white/10 p-4">
                <div class="mb-3 flex items-center gap-3 px-1">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-semibold text-white">{{ $adminInitial }}</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium">{{ auth()->user()->name }}</span>
                        <span class="block truncate text-xs text-primary-200/70">{{ auth()->user()->email }}</span>
                    </span>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('admin.logout'))
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg border border-white/15 px-3 py-2 text-sm font-medium text-primary-100 transition hover:bg-white/10">
                            <x-icon name="log-out" :size="16" />
                            Keluar
                        </button>
                    </form>
                @endif
            </div>
        @endauth
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-line bg-surface/90 px-4 backdrop-blur sm:gap-4 sm:px-6 lg:px-8">
            <button type="button" @click="sidebarOpen = true" class="rounded-lg p-2 text-muted transition hover:bg-primary-50 hover:text-ink lg:hidden" aria-label="Buka menu">
                <x-icon name="menu" :size="22" />
            </button>

            <div class="min-w-0 flex-1">
                <p class="truncate font-display text-lg font-semibold text-ink">@yield('title', 'Dashboard')</p>
            </div>

            <div class="relative" @click.outside="userMenuOpen = false">
                <button
                    type="button"
                    @click="userMenuOpen = ! userMenuOpen"
                    class="flex items-center gap-2 rounded-full border border-line bg-surface py-1 pl-1 pr-2.5 text-sm font-medium text-ink transition hover:border-primary-200 hover:bg-primary-50"
                    :aria-expanded="userMenuOpen.toString()"
                    aria-haspopup="menu"
                >
                    <span class="flex size-8 items-center justify-center rounded-full bg-primary-100 text-xs font-semibold text-primary-800">{{ $adminInitial }}</span>
                    <span class="hidden max-w-36 truncate sm:block">{{ $adminUser?->name ?? 'Admin' }}</span>
                    <x-icon name="chevron-down" :size="15" class="text-muted" />
                </button>

                <div
                    x-show="userMenuOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    class="absolute right-0 mt-2 w-56 rounded-xl border border-line bg-surface p-1.5 shadow-lg"
                    role="menu"
                >
                    <div class="border-b border-line px-3 py-2">
                        <p class="truncate text-sm font-semibold text-ink">{{ $adminUser?->name ?? 'Admin' }}</p>
                        <p class="truncate text-xs text-muted">{{ $adminUser?->email }}</p>
                    </div>
                    @if (\Illuminate\Support\Facades\Route::has('admin.profile.edit'))
                        <a href="{{ route('admin.profile.edit') }}" class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink transition hover:bg-primary-50" role="menuitem">
                            <x-icon name="user-round" :size="16" class="text-muted" />
                            Profil Admin
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('admin.logout'))
                        <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-danger transition hover:bg-red-50" role="menuitem">
                                <x-icon name="log-out" :size="16" />
                                Keluar
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </header>

        <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <div class="mx-auto w-full max-w-7xl">
                @if (session('success') || session('error') || session('warning') || session('info'))
                    <div class="mb-6 space-y-3">
                        @if (session('success'))
                            <x-shared.alert variant="success" dismissible>{{ session('success') }}</x-shared.alert>
                        @endif
                        @if (session('error'))
                            <x-shared.alert variant="danger" dismissible>{{ session('error') }}</x-shared.alert>
                        @endif
                        @if (session('warning'))
                            <x-shared.alert variant="warning" dismissible>{{ session('warning') }}</x-shared.alert>
                        @endif
                        @if (session('info'))
                            <x-shared.alert variant="info" dismissible>{{ session('info') }}</x-shared.alert>
                        @endif
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="border-t border-line px-4 py-4 text-center text-xs text-muted sm:px-6 lg:px-8">
            &copy; {{ date('Y') }} {{ config('app.name', 'dQueen Florist') }} — Panel Admin
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
