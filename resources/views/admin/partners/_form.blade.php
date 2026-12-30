@php
    $partner = $partner ?? null;
    $isEdit = $partner !== null;
    $currentLogoUrl = $isEdit && $partner->logo_path
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($partner->logo_path)
        : null;
    $logoHelp = 'Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.'.($isEdit ? ' Biarkan kosong jika tidak mengganti logo.' : '');
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.partners.update', $partner) : route('admin.partners.store') }}"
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
            <x-shared.card title="Informasi Mitra" description="Nama, website, dan deskripsi mitra." icon="handshake">
                <div class="space-y-5">
                    <x-shared.input
                        name="name"
                        label="Nama Mitra"
                        :value="$partner->name ?? ''"
                        required
                        maxlength="255"
                        placeholder="Contoh: Taman Bunga Nusantara"
                    />
                    <x-shared.input
                        name="website_url"
                        type="url"
                        label="Website Mitra"
                        :value="$partner->website_url ?? ''"
                        maxlength="255"
                        placeholder="https://contoh.com"
                        help="Opsional. Harus berupa URL http/https yang valid."
                    />
                    <x-shared.textarea
                        name="description"
                        label="Deskripsi"
                        :value="$partner->description ?? ''"
                        rows="4"
                        maxlength="5000"
                        placeholder="Deskripsi singkat tentang mitra..."
                    />
                </div>
            </x-shared.card>

            <x-shared.card
                title="Logo Mitra"
                description="Logo yang ditampilkan pada bagian mitra di website."
                icon="image-plus"
                icon-class="bg-secondary-50 text-secondary-600"
            >
                <x-admin.image-field
                    name="logo"
                    label="Upload logo mitra"
                    :current-url="$currentLogoUrl"
                    :current-alt="'Logo '.($partner->name ?? 'mitra')"
                    :required="! $isEdit"
                    :help="$logoHelp"
                    current-class="object-contain bg-white"
                />
            </x-shared.card>
        </div>

        <aside class="space-y-6">
            <x-shared.card title="Status & Urutan" description="Atur tampilan mitra di website." icon="sliders-horizontal" icon-class="bg-amber-50 text-warning">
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
                                @checked(old('is_active', $partner->is_active ?? true))
                            >
                            <span>
                                <span class="block text-sm font-medium text-ink">Tampilkan mitra</span>
                                <span class="mt-0.5 block text-xs text-muted">Mitra nonaktif tidak tampil di website publik.</span>
                            </span>
                        </label>
                    </div>

                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$partner->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Aksi">
                <div class="space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Mitra' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.partners.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </x-shared.card>
        </aside>
    </div>
</form>
