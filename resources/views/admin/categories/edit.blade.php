@extends('layouts.admin')

@section('title', 'Edit Kategori')

@section('content')
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted transition hover:text-primary-700">
                <x-icon name="arrow-left" :size="16" />
                Kembali ke daftar kategori
            </a>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl font-semibold text-ink">Edit Kategori</h1>
                @if ($category->is_active)
                    <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
                @else
                    <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
                @endif
            </div>
            <p class="mt-1 text-sm text-muted">Perbarui informasi kategori "{{ $category->name }}".</p>
        </div>

        @include('admin.categories._form', ['category' => $category])
    </div>
@endsection
