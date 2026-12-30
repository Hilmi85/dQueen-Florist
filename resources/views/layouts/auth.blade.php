<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk Admin') — {{ config('app.name', 'dQueen Florist') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-ink antialiased">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
        <div class="pointer-events-none absolute -left-24 -top-24 size-72 rounded-full bg-primary-100/70 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-24 size-80 rounded-full bg-secondary-100/80 blur-3xl" aria-hidden="true"></div>

        <main class="relative w-full max-w-md">
            <div class="mb-6 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-primary-600 text-white shadow-soft">
                        <x-icon name="flower-2" :size="24" />
                    </span>
                    <span class="font-display text-2xl font-semibold text-primary-900">dQueen Florist</span>
                </a>
            </div>

            <div class="rounded-2xl border border-line bg-surface p-6 shadow-soft sm:p-8">
                @yield('content')
            </div>

            <p class="mt-6 text-center text-xs text-muted">Panel Admin dQueen Florist</p>
        </main>
    </div>
</body>
</html>
