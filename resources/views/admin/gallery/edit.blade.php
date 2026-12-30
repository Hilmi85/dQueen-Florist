@extends('layouts.admin')

@section('title', 'Edit Item Galeri')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Edit Item Galeri"
            :description="'Perbarui item galeri “'.$galleryItem->title.'”.'"
            :back-route="'admin.gallery.index'"
            back-label="Kembali ke daftar galeri"
        >
            @if ($galleryItem->is_active)
                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
            @endif
        </x-admin.page-header>

        @include('admin.gallery._form', ['galleryItem' => $galleryItem])
    </div>
@endsection
