@extends('layouts.admin')

@section('title', 'Tambah Kategori')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted transition hover:text-primary-700">
                <x-icon name="arrow-left" :size="16" />
                Kembali ke daftar kategori
            </a>
            <h1 class="mt-3 font-display text-2xl font-semibold text-ink">Tambah Kategori</h1>
            <p class="mt-1 text-sm text-muted">Lengkapi data kategori produk baru.</p>
        </div>

        @include('admin.categories._form', ['category' => null])
    </div>
@endsection
