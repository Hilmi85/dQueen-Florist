@extends('layouts.public')

@section('title', 'Mitra')

@section('meta_description', 'Mitra dan rekan kerja dQueen Florist.')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">Mitra</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="handshake" :size="14" />
                Mitra
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Mitra Kami</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                Kami bekerja sama dengan mitra terpercaya untuk menghadirkan rangkaian dan layanan terbaik.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($partners->isEmpty())
            <x-shared.empty-state
                icon="handshake"
                title="Belum ada mitra aktif"
                description="Informasi mitra kami sedang disiapkan. Silakan kembali lagi nanti."
            >
                <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
            </x-shared.empty-state>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($partners as $partner)
                    <article class="flex h-full flex-col rounded-2xl border border-line bg-surface p-6 text-center shadow-xs transition duration-200 hover:shadow-soft">
                        <div class="flex h-24 items-center justify-center rounded-xl bg-background/70 px-4">
                            @if ($partner->logo_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($partner->logo_path) }}"
                                    alt="Logo {{ $partner->name }}"
                                    class="max-h-20 w-auto max-w-full object-contain"
                                    loading="lazy"
                                >
                            @else
                                <span class="flex size-14 items-center justify-center rounded-full bg-primary-50 text-primary-500">
                                    <x-icon name="handshake" :size="28" />
                                </span>
                            @endif
                        </div>

                        <h2 class="mt-4 font-display text-lg font-semibold text-ink">{{ $partner->name }}</h2>
                        @if ($partner->description)
                            <p class="mt-2 flex-1 text-sm leading-relaxed text-muted">{{ $partner->description }}</p>
                        @endif

                        @if ($partner->website_url && \App\Support\SafeUrl::isHttpUrl($partner->website_url))
                            <div class="mt-5">
                                <a
                                    href="{{ $partner->website_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary-700 transition hover:text-primary-900"
                                    aria-label="Kunjungi situs web {{ $partner->name }} (terbuka di tab baru)"
                                >
                                    <x-icon name="globe" :size="16" />
                                    <span>Kunjungi Website</span>
                                    <x-icon name="external-link" :size="15" />
                                </a>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
