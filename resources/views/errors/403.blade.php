@extends('layouts.public')

@section('title', 'Akses Ditolak')

@section('content')
    <section class="mx-auto flex max-w-3xl items-center justify-center px-4 py-20 sm:px-6 lg:px-8">
        <x-shared.error-state
            icon="lock-keyhole"
            title="403 — Akses ditolak"
            description="Anda tidak memiliki izin untuk mengakses halaman ini."
            class="w-full"
        >
            <x-shared.button :href="url('/')" icon="arrow-left">Kembali ke Beranda</x-shared.button>
        </x-shared.error-state>
    </section>
@endsection
