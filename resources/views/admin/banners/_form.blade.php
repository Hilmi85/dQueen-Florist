@php
    $banner = $banner ?? null;
    $isEdit = $banner !== null;
    $currentImageUrl = $isEdit && $banner->image_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path)
        : null;
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.banners.update', $banner) : route('admin.banners.store') }}"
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
            <x-shared.card title="Konten Banner" description="Judul, subjudul, dan tombol ajakan." icon="image">
                <div class="space-y-5">
                    <x-shared.input
                        name="title"
                        label="Judul Banner"
                        :value="$banner->title ?? ''"
                        required
                        maxlength="255"
                        placeholder="Contoh: Promo Buket Mawar"
                    />
                    <x-shared.input
                        name="subtitle"
                        label="Subjudul"
                        :value="$banner->subtitle ?? ''"
                        maxlength="255"
                        placeholder="Teks pendukung singkat (opsional)"
                    />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-shared.input
                            name="button_label"
                            label="Label Tombol"
                            :value="$banner->button_label ?? ''"
                            maxlength="100"
                            placeholder="Contoh: Lihat Katalog"
                        />
                        <x-shared.input
                            name="button_link"
                            label="Link Tombol"
                            :value="$banner->button_link ?? ''"
                            maxlength="2048"
                            placeholder="https://... atau /katalog"
                            help="URL http/https atau path internal yang diawali /."
                        />
                    </div>
                </div>
            </x-shared.card>

            <x-shared.card title="Gambar Banner" description="Gambar utama yang tampil di banner." icon="image-plus" icon-class="bg-secondary-50 text-secondary-600">
                <x-admin.image-field
                    name="image"
                    label="Upload gambar banner"
                    :current-url="$currentImageUrl"
                    :current-alt="$banner->title ?? 'Gambar banner'"
                    :required="! $isEdit"
                    help="Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB. Disarankan lanskap 16:9."
                />
            </x-shared.card>
        </div>

        <aside class="space-y-6">
            <x-shared.card title="Status & Urutan" description="Atur tampilan banner di website." icon="sliders-horizontal" icon-class="bg-amber-50 text-warning">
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
                                @checked(old('is_active', $banner->is_active ?? true))
                            >
                            <span>
                                <span class="block text-sm font-medium text-ink">Tampilkan banner</span>
                                <span class="mt-0.5 block text-xs text-muted">Banner nonaktif tidak tampil di beranda.</span>
                            </span>
                        </label>
                    </div>

                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$banner->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Aksi">
                <div class="space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Banner' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.banners.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </x-shared.card>
        </aside>
    </div>
</form>
