@php
    $category = $category ?? null;
    $isEdit = $category !== null;
    $currentImageUrl = $isEdit && $category->image_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image_path)
        : null;
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
    enctype="multipart/form-data"
    class="space-y-6"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                        <x-icon name="tags" :size="20" />
                    </span>
                    <div>
                        <h2 class="font-display text-base font-semibold text-ink">Informasi Kategori</h2>
                        <p class="text-xs text-muted">Nama, slug, dan deskripsi kategori.</p>
                    </div>
                </div>

                <div class="mt-5 space-y-5">
                    <x-shared.input
                        name="name"
                        label="Nama Kategori"
                        :value="$category->name ?? ''"
                        required
                        maxlength="255"
                        placeholder="Contoh: Buket Bunga"
                    />

                    <x-shared.input
                        name="slug"
                        label="Slug"
                        :value="$category->slug ?? ''"
                        maxlength="255"
                        placeholder="otomatis-dari-nama"
                        help="Biarkan kosong untuk membuat slug otomatis dari nama. Gunakan huruf kecil, angka, dan tanda hubung."
                    />

                    <x-shared.textarea
                        name="description"
                        label="Deskripsi"
                        :value="$category->description ?? ''"
                        rows="4"
                        maxlength="5000"
                        placeholder="Tambahkan deskripsi singkat tentang kategori ini..."
                    />
                </div>
            </section>

            <section class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-secondary-50 text-secondary-600">
                        <x-icon name="image-plus" :size="20" />
                    </span>
                    <div>
                        <h2 class="font-display text-base font-semibold text-ink">Gambar Kategori</h2>
                        <p class="text-xs text-muted">Opsional. Gambar membantu pengunjung mengenali kategori.</p>
                    </div>
                </div>

                <div class="mt-5 space-y-4" x-data="{ preview: null, fileName: '' }">
                    @if ($currentImageUrl)
                        <div>
                            <p class="mb-2 text-xs font-medium text-muted">Gambar saat ini</p>
                            <img src="{{ $currentImageUrl }}" alt="{{ $category->name }}" class="h-44 w-full max-w-sm rounded-xl border border-line object-cover">
                        </div>
                    @endif

                    <div>
                        <label for="image" class="form-label">Upload gambar {{ $isEdit ? 'baru ' : '' }}(opsional)</label>
                        <input
                            id="image"
                            name="image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full cursor-pointer rounded-lg border border-line bg-surface text-sm text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100 @error('image') form-input-error @enderror"
                            @change="
                                const file = $event.target.files[0];
                                if (file) {
                                    preview = URL.createObjectURL(file);
                                    fileName = file.name;
                                } else {
                                    preview = null;
                                    fileName = '';
                                }
                            "
                        >
                        <p class="form-help">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</p>
                        @error('image')
                            <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="preview" x-cloak>
                        <p class="mb-2 text-xs font-medium text-muted">Pratinjau gambar baru</p>
                        <img :src="preview" :alt="'Pratinjau ' + fileName" class="h-44 w-full max-w-sm rounded-xl border border-line object-cover">
                    </div>
                </div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-amber-50 text-warning">
                        <x-icon name="sliders-horizontal" :size="20" />
                    </span>
                    <div>
                        <h2 class="font-display text-base font-semibold text-ink">Status &amp; Urutan</h2>
                        <p class="text-xs text-muted">Pengaturan tampilan kategori.</p>
                    </div>
                </div>

                <div class="mt-5 space-y-5">
                    <input type="hidden" name="is_active" value="0">
                    <label for="is_active" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-background/60 p-3.5">
                        <input
                            id="is_active"
                            name="is_active"
                            type="checkbox"
                            value="1"
                            class="form-checkbox mt-0.5"
                            @checked(old('is_active', $category->is_active ?? true))
                        >
                        <span>
                            <span class="block text-sm font-medium text-ink">Tampilkan kategori</span>
                            <span class="mt-0.5 block text-xs text-muted">Kategori nonaktif tidak tampil di website publik.</span>
                        </span>
                    </label>

                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$category->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                </div>
            </section>

            <section class="rounded-2xl border border-line bg-surface p-5 shadow-xs sm:p-6">
                <h2 class="font-display text-base font-semibold text-ink">Aksi</h2>
                <div class="mt-4 space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.categories.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </section>
        </aside>
    </div>
</form>
