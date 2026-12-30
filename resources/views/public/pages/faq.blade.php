@extends('layouts.public')

@section('title', 'FAQ')

@section('meta_description', 'Pertanyaan yang sering diajukan seputar produk dan layanan dQueen Florist.')

@section('content')
    <section class="border-b border-line bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="transition hover:text-primary-700">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="font-medium text-ink" aria-current="page">FAQ</span>
            </nav>

            <p class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-200">
                <x-icon name="circle-help" :size="14" />
                FAQ
            </p>
            <h1 class="mt-4 font-display text-3xl font-semibold text-primary-900 sm:text-4xl">Pertanyaan yang Sering Diajukan</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-muted sm:text-base">
                Temukan jawaban atas pertanyaan umum seputar produk, pemesanan, dan layanan dQueen Florist.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($faqs->isEmpty())
            <x-shared.empty-state
                icon="circle-help"
                title="Belum ada FAQ aktif"
                description="Daftar pertanyaan yang sering diajukan sedang disiapkan. Jika Anda memiliki pertanyaan, silakan hubungi kami langsung."
            >
                <x-shared.button :href="route('public.contact')" variant="outline" icon="message-circle">Hubungi Kami</x-shared.button>
            </x-shared.empty-state>
        @else
            <div class="space-y-3" x-data="{ open: null }">
                @foreach ($faqs as $faq)
                    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
                        <h2>
                            <button
                                type="button"
                                id="faq-button-{{ $loop->index }}"
                                class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left transition hover:bg-primary-50/60 sm:px-6"
                                aria-expanded="false"
                                @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
                                :aria-expanded="(open === {{ $loop->index }}).toString()"
                                aria-controls="faq-panel-{{ $loop->index }}"
                            >
                                <span class="text-sm font-semibold text-ink sm:text-base">{{ $faq->question }}</span>
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-600">
                                    <x-icon name="chevron-down" :size="17" class="transition-transform duration-200" x-bind:class="open === {{ $loop->index }} ? 'rotate-180' : ''" />
                                </span>
                            </button>
                        </h2>
                        <div
                            id="faq-panel-{{ $loop->index }}"
                            role="region"
                            aria-labelledby="faq-button-{{ $loop->index }}"
                            class="border-t border-line px-5 py-4 sm:px-6"
                            x-show="open === {{ $loop->index }}"
                            x-cloak
                        >
                            <p class="whitespace-pre-line text-sm leading-relaxed text-muted sm:text-base">{{ $faq->answer }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 rounded-2xl border border-line bg-surface p-6 text-center shadow-xs">
                <h2 class="font-display text-xl font-semibold text-primary-900">Masih memiliki pertanyaan?</h2>
                <p class="mt-2 text-sm text-muted">Tim kami siap membantu Anda melalui WhatsApp atau halaman kontak.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-3">
                    <x-shared.button :href="route('public.contact')" icon="message-circle">Hubungi Kami</x-shared.button>
                </div>
            </div>
        @endif
    </section>
@endsection
