@extends('layouts.admin')

@section('title', 'Edit Produk')

@section('content')
    <div class="space-y-6">
        <x-admin.page-header
            title="Edit Produk"
            :description="'Perbarui informasi produk “'.$product->name.'”.'"
            :back-route="'admin.products.index'"
            back-label="Kembali ke daftar produk"
        >
            @if ($product->is_active)
                <x-shared.badge variant="success" icon="circle-check">Aktif</x-shared.badge>
            @else
                <x-shared.badge variant="neutral" icon="circle-minus">Nonaktif</x-shared.badge>
            @endif
            @if ($product->is_available)
                <x-shared.badge variant="success" icon="circle-check">Tersedia</x-shared.badge>
            @else
                <x-shared.badge variant="danger" icon="circle-x">Tidak Tersedia</x-shared.badge>
            @endif
        </x-admin.page-header>

        @include('admin.products._form', ['product' => $product])

        <section id="gambar" class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6" aria-labelledby="existing-images-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                        <x-icon name="images" :size="20" />
                    </span>
                    <div>
                        <h2 id="existing-images-heading" class="font-display text-base font-semibold text-ink">Gambar Produk Saat Ini</h2>
                        <p class="text-xs text-muted">{{ $product->images->count() }} gambar tersimpan. Maksimal 8 gambar per produk.</p>
                    </div>
                </div>
            </div>

            @if ($product->images->isEmpty())
                <div class="mt-5">
                    <x-shared.empty-state icon="image-plus" title="Belum ada gambar" description="Unggah gambar baru melalui form produk di atas." />
                </div>
            @else
                <div class="mt-5 grid gap-4 lg:grid-cols-2">
                    @foreach ($product->images as $image)
                        <article class="flex flex-col gap-4 rounded-xl border border-line bg-background/40 p-4 sm:flex-row">
                            <x-shared.thumbnail
                                :src="\Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path)"
                                :alt="$image->alt_text ?: $product->name"
                                size="h-28 w-full sm:w-28"
                                class="rounded-xl"
                            />
                            <div class="min-w-0 flex-1 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($image->is_primary)
                                        <x-shared.badge variant="primary" icon="star">Gambar Utama</x-shared.badge>
                                    @else
                                        <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-shared.button type="submit" variant="outline" size="sm" icon="star">Jadikan Utama</x-shared.button>
                                        </form>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('admin.products.images.update', [$product, $image]) }}" class="grid gap-3 sm:grid-cols-[1fr_5.5rem_auto] sm:items-end">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label for="alt_text_{{ $image->id }}" class="form-label">Alt text</label>
                                        <input id="alt_text_{{ $image->id }}" name="alt_text" type="text" value="{{ $image->alt_text }}" maxlength="255" class="form-input">
                                    </div>
                                    <div>
                                        <label for="sort_order_{{ $image->id }}" class="form-label">Urutan</label>
                                        <input id="sort_order_{{ $image->id }}" name="sort_order" type="number" min="0" step="1" value="{{ $image->sort_order }}" class="form-input">
                                    </div>
                                    <x-shared.button type="submit" variant="outline" size="sm" icon="save" class="sm:mb-0.5">Simpan</x-shared.button>
                                </form>

                                <div class="flex justify-end">
                                    <x-shared.delete-button
                                        :action="route('admin.products.images.destroy', [$product, $image])"
                                        :item-name="'gambar produk '.$product->name"
                                        :description="'Gambar ini akan dihapus permanen beserta filenya.'"
                                        title="Hapus gambar produk?"
                                    />
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
