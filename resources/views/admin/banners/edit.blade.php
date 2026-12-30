@extends('layouts.admin')

@section('title', 'Edit Banner')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Edit Banner"
            :description="'Perbarui banner “'.$banner->title.'”.'"
            :back-route="'admin.banners.index'"
            back-label="Kembali ke daftar banner"
        >
            @if ($banner->is_active)
                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
            @endif
        </x-admin.page-header>

        @include('admin.banners._form', ['banner' => $banner])
    </div>
@endsection
