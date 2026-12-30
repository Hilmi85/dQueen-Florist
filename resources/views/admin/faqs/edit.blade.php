@extends('layouts.admin')

@section('title', 'Edit FAQ')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Edit FAQ"
            :description="'Perbarui FAQ “'.$faq->question.'”.'"
            :back-route="'admin.faqs.index'"
            back-label="Kembali ke daftar FAQ"
        >
            @if ($faq->is_active)
                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
            @endif
        </x-admin.page-header>

        @include('admin.faqs._form', ['faq' => $faq])
    </div>
@endsection
