@php
    $galleryItem = $galleryItem ?? null;
    $isEdit = $galleryItem !== null;
    $currentImageUrl = $isEdit && $galleryItem->image_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($galleryItem->image_path)
        : null;
    $imageHelp = 'Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.'.($isEdit ? ' Biarkan kosong jika tidak mengganti gambar.' : '');
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.gallery.update', $galleryItem) : route('admin.gallery.store') }}"
    enctype="multipart/form-data"
    class="space-y-6"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-shared.card title="Informasi Galeri" description="Judul dan deskripsi singkat foto kegiatan." icon="images">
                <div class="space-y-5">
                    <x-shared.input
                        name="title"
                        label="Judul Item Galeri"
                        :value="$galleryItem->title ?? ''"
                        required
                        maxlength="255"
                        placeholder="Contoh: Dekorasi Pernikahan di Taman"
                    />
                    <x-shared.textarea
                        name="description"
                        label="Deskripsi"
                        :value="$galleryItem->description ?? ''"
                        rows="4"
                        maxlength="5000"
                        placeholder="Ceritakan singkat momen atau kegiatan pada foto ini..."
                    />
                </div>
            </x-shared.card>

            <x-shared.card
                title="Gambar Galeri"
                description="Foto yang akan ditampilkan di halaman galeri."
                icon="image-plus"
                icon-class="bg-secondary-50 text-secondary-600"
            >
                <x-admin.image-field
                    name="image"
                    label="Upload gambar galeri"
                    :current-url="$currentImageUrl"
                    :current-alt="$galleryItem->title ?? 'Gambar galeri'"
                    :required="! $isEdit"
                    :help="$imageHelp"
                />
            </x-shared.card>
        </div>

        <aside class="space-y-6">
            <x-shared.card title="Status & Urutan" description="Atur tampilan item galeri di website." icon="sliders-horizontal" icon-class="bg-amber-50 text-warning">
                <div class="space-y-5">
                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <label for="is_active" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-background/60 p-3.5">
                            <input
                                id="is_active"
                                name="is_active"
                                type="checkbox"
                                value="1"
                                class="form-checkbox mt-0.5"
                                @checked(old('is_active', $galleryItem->is_active ?? true))
                            >
                            <span>
                                <span class="block text-sm font-medium text-ink">Tampilkan item galeri</span>
                                <span class="mt-0.5 block text-xs text-muted">Item nonaktif tidak tampil di halaman galeri publik.</span>
                            </span>
                        </label>
                    </div>

                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$galleryItem->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Aksi">
                <div class="space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Item Galeri' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.gallery.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </x-shared.card>
        </aside>
    </div>
</form>
