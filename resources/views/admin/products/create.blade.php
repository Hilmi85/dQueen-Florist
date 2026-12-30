@extends('layouts.admin')

@section('title', 'Tambah Produk')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Tambah Produk"
            description="Lengkapi informasi produk, harga, status, dan gambar produk."
            :back-route="'admin.products.index'"
            back-label="Kembali ke daftar produk"
        />

        @include('admin.products._form', ['product' => null])
    </div>
@endsection
