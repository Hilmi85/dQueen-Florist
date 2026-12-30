@extends('layouts.admin')

@section('title', 'Tambah Katalog')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Tambah Katalog"
            description="Unggah katalog PDF baru beserta judul, deskripsi, dan thumbnail."
            :back-route="'admin.catalogs.index'"
            back-label="Kembali ke daftar katalog"
        />

        @include('admin.catalogs._form', ['catalog' => null])
    </div>
@endsection
