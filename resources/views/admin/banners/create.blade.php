@extends('layouts.admin')

@section('title', 'Tambah Banner')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Tambah Banner"
            description="Unggah gambar banner dan atur teks serta tombolnya."
            :back-route="'admin.banners.index'"
            back-label="Kembali ke daftar banner"
        />

        @include('admin.banners._form', ['banner' => null])
    </div>
@endsection
