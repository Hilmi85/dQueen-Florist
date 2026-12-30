@extends('layouts.admin')

@section('title', 'Tambah FAQ')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Tambah FAQ"
            description="Tulis pertanyaan yang sering diajukan beserta jawabannya."
            :back-route="'admin.faqs.index'"
            back-label="Kembali ke daftar FAQ"
        />

        @include('admin.faqs._form', ['faq' => null])
    </div>
@endsection
