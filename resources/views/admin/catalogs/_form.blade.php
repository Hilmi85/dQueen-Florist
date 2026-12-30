@php
    $catalog = $catalog ?? null;
    $isEdit = $catalog !== null;
    $currentThumbnailUrl = $isEdit && $catalog->thumbnail_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($catalog->thumbnail_path)
        : null;
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.catalogs.update', $catalog) : route('admin.catalogs.store') }}"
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
            <x-shared.card title="Informasi Katalog" description="Judul dan deskripsi katalog PDF." icon="book-open">
                <div class="space-y-5">
                    <x-shared.input
                        name="title"
                        label="Judul Katalog"
                        :value="$catalog->title ?? ''"
                        required
                        maxlength="255"
                        placeholder="Contoh: Katalog Buket Bunga 2026"
                    />
                    <x-shared.textarea
                        name="description"
                        label="Deskripsi"
                        :value="$catalog->description ?? ''"
                        rows="4"
                        maxlength="5000"
                        placeholder="Deskripsi singkat isi katalog..."
                    />
                </div>
            </x-shared.card>

            <x-shared.card
                title="File Katalog"
                description="PDF disimpan secara privat dan hanya dapat diakses melalui panel Admin atau halaman katalog aktif."
                icon="file-text"
                icon-class="bg-secondary-50 text-secondary-600"
            >
                <div class="space-y-5">
                    @if ($isEdit && $catalog->pdf_path)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-background/60 px-4 py-3">
                            <span class="flex items-center gap-2 text-sm text-ink">
                                <x-icon name="file-text" :size="17" class="text-primary-600" />
                                PDF saat ini tersimpan
                            </span>
                            <x-shared.button :href="route('admin.catalogs.preview', $catalog)" variant="outline" size="sm" icon="eye" target="_blank" rel="noopener noreferrer">
                                Pratinjau
                            </x-shared.button>
                        </div>
                    @endif

                    <div>
                        <label for="pdf" class="form-label">
                            File PDF {{ $isEdit ? 'baru ' : '' }}@if (! $isEdit)<span class="text-danger" aria-hidden="true">*</span>@endif
                        </label>
                        <input
                            id="pdf"
                            name="pdf"
                            type="file"
                            accept="application/pdf"
                            @if (! $isEdit) required @endif
                            class="block w-full cursor-pointer rounded-lg border border-line bg-surface text-sm text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100 @error('pdf') form-input-error @enderror"
                        >
                        <p class="form-help">Hanya file PDF valid. Ukuran maksimal 20 MB.{{ $isEdit ? ' Biarkan kosong jika tidak mengganti PDF.' : '' }}</p>
                        @error('pdf')
                            <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
                        @enderror
                    </div>

                    <x-admin.image-field
                        name="thumbnail"
                        label="Thumbnail Katalog"
                        :current-url="$currentThumbnailUrl"
                        :current-alt="$catalog->title ?? 'Thumbnail katalog'"
                        help="Opsional. Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB."
                    />
                </div>
            </x-shared.card>
        </div>

        <aside class="space-y-6">
            <x-shared.card title="Status & Urutan" description="Atur tampilan katalog di website." icon="sliders-horizontal" icon-class="bg-amber-50 text-warning">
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
                                @checked(old('is_active', $catalog->is_active ?? true))
                            >
                            <span>
                                <span class="block text-sm font-medium text-ink">Tampilkan katalog</span>
                                <span class="mt-0.5 block text-xs text-muted">Katalog nonaktif dan PDF-nya tidak ditampilkan ke publik.</span>
                            </span>
                        </label>
                    </div>

                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$catalog->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Aksi">
                <div class="space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Katalog' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.catalogs.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </x-shared.card>
        </aside>
    </div>
</form>
