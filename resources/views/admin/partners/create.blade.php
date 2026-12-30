@extends('layouts.admin')

@section('title', 'Tambah Mitra')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Tambah Mitra"
            description="Unggah logo dan lengkapi informasi mitra kerja sama."
            :back-route="'admin.partners.index'"
            back-label="Kembali ke daftar mitra"
        />

        @include('admin.partners._form', ['partner' => null])
    </div>
@endsection
