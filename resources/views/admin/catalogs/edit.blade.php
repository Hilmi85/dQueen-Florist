@extends('layouts.admin')

@section('title', 'Edit Katalog')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Edit Katalog"
            :description="'Perbarui informasi katalog “'.$catalog->title.'”.'"
            :back-route="'admin.catalogs.index'"
            back-label="Kembali ke daftar katalog"
        >
            @if ($catalog->is_active)
                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
            @endif
            @if ($catalog->pdf_path)
                <x-shared.button :href="route('admin.catalogs.preview', $catalog)" variant="outline" size="sm" icon="eye" target="_blank" rel="noopener noreferrer">
                    Pratinjau PDF
                </x-shared.button>
            @endif
        </x-admin.page-header>

        @include('admin.catalogs._form', ['catalog' => $catalog])
    </div>
@endsection
