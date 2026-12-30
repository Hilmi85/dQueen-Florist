@extends('layouts.public')

@section('title', 'Halaman Tidak Ditemukan')

@section('content')
    <section class="mx-auto flex max-w-3xl items-center justify-center px-4 py-20 sm:px-6 lg:px-8">
        <x-shared.error-state
            icon="circle-help"
            title="404 — Halaman tidak ditemukan"
            description="Halaman yang Anda cari tidak tersedia atau sudah dipindahkan."
            class="w-full"
        >
            <x-shared.button :href="url('/')" icon="arrow-left">Kembali ke Beranda</x-shared.button>
        </x-shared.error-state>
    </section>
@endsection
