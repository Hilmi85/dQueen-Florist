@extends('layouts.admin')

@section('title', 'Tambah Item Galeri')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Tambah Item Galeri"
            description="Unggah foto kegiatan baru beserta judul dan deskripsinya."
            :back-route="'admin.gallery.index'"
            back-label="Kembali ke daftar galeri"
        />

        @include('admin.gallery._form', ['galleryItem' => null])
    </div>
@endsection
