@extends('layouts.admin')

@section('title', 'Edit Mitra')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Edit Mitra"
            :description="'Perbarui informasi mitra “'.$partner->name.'”.'"
            :back-route="'admin.partners.index'"
            back-label="Kembali ke daftar mitra"
        >
            @if ($partner->is_active)
                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
            @endif
        </x-admin.page-header>

        @include('admin.partners._form', ['partner' => $partner])
    </div>
@endsection
