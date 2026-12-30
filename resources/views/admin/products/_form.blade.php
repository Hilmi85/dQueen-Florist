@php
    $product = $product ?? null;
    $isEdit = $product !== null;
    $priceType = old('price_type', $product->price_type ?? 'fixed');
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}"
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
            <x-shared.card title="Informasi Produk" description="Nama, kategori, slug, dan deskripsi produk." icon="package">
                <div class="space-y-5">
                    <x-shared.input
                        name="name"
                        label="Nama Produk"
                        :value="$product->name ?? ''"
                        required
                        maxlength="255"
                        placeholder="Contoh: Buket Mawar Pink"
                    />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-shared.select
                            name="category_id"
                            label="Kategori"
                            :options="$categories->pluck('name', 'id')->all()"
                            :selected="$product->category_id ?? ''"
                            placeholder="Pilih kategori"
                            required
                        />

                        <x-shared.input
                            name="slug"
                            label="Slug"
                            :value="$product->slug ?? ''"
                            maxlength="255"
                            placeholder="otomatis-dari-nama"
                            help="Biarkan kosong untuk membuat slug otomatis dari nama."
                        />
                    </div>

                    <x-shared.textarea
                        name="description"
                        label="Deskripsi"
                        :value="$product->description ?? ''"
                        rows="6"
                        maxlength="20000"
                        placeholder="Jelaskan detail produk, bahan, ukuran, atau catatan penting lainnya..."
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Harga Produk" description="Tentukan jenis dan nominal harga produk." icon="tags" icon-class="bg-amber-50 text-warning">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-shared.select
                        name="price_type"
                        label="Jenis Harga"
                        :options="\App\Support\PriceFormatter::TYPES"
                        :selected="$priceType"
                        required
                    />

                    <x-shared.input
                        name="price"
                        type="number"
                        label="Harga (Rupiah)"
                        :value="$product->price ?? ''"
                        min="0"
                        step="0.01"
                        max="9999999999999.99"
                        placeholder="Contoh: 150000"
                        help="Wajib diisi untuk Harga Tetap dan Mulai Dari. Diabaikan jika memilih Hubungi Kami."
                    />
                </div>
            </x-shared.card>

            <x-shared.card
                :title="$isEdit ? 'Tambah Gambar Baru' : 'Gambar Produk'"
                description="Unggah hingga 8 gambar. Gambar pertama otomatis menjadi gambar utama jika belum ada."
                icon="image-plus"
                icon-class="bg-secondary-50 text-secondary-600"
            >
                <div class="space-y-4" x-data="{ previews: [] }">
                    <div>
                        <label for="images" class="form-label">Pilih gambar (bisa lebih dari satu)</label>
                        <input
                            id="images"
                            name="images[]"
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full cursor-pointer rounded-lg border border-line bg-surface text-sm text-muted file:mr-4 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-primary-700 hover:file:bg-primary-100 @if ($errors->has('images')) form-input-error @endif"
                            @change="previews = Array.from($event.target.files).map(file => ({ url: URL.createObjectURL(file), name: file.name }))"
                        >
                        <p class="form-help">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB per gambar, maksimal 8 gambar per produk.</p>
                        @if ($errors->has('images'))
                            <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $errors->first('images') }}</p>
                        @endif
                        @foreach ($errors->getBag('default')->messages() as $key => $messages)
                            @if (str_starts_with($key, 'images.'))
                                @foreach ($messages as $message)
                                    <p class="form-error"><x-icon name="circle-alert" :size="14" />{{ $message }}</p>
                                @endforeach
                            @endif
                        @endforeach
                    </div>

                    <div x-show="previews.length > 0" x-cloak>
                        <p class="mb-2 text-xs font-medium text-muted">Pratinjau gambar baru</p>
                        <div class="flex flex-wrap gap-3">
                            <template x-for="file in previews" :key="file.url">
                                <figure class="w-24">
                                    <img :src="file.url" :alt="file.name" class="h-24 w-24 rounded-xl border border-line object-cover">
                                    <figcaption class="mt-1 truncate text-[11px] text-muted" x-text="file.name"></figcaption>
                                </figure>
                            </template>
                        </div>
                    </div>
                </div>
            </x-shared.card>
        </div>

        <aside class="space-y-6">
            <x-shared.card title="Status & Penanda" description="Atur visibilitas dan penanda produk." icon="sliders-horizontal" icon-class="bg-amber-50 text-warning">
                <div class="space-y-3">
                    @foreach ([
                        ['name' => 'is_active', 'label' => 'Tampilkan produk', 'description' => 'Produk nonaktif tidak tampil di website publik.', 'default' => true],
                        ['name' => 'is_available', 'label' => 'Produk tersedia', 'description' => 'Tandai produk sedang tersedia untuk dipesan.', 'default' => true],
                        ['name' => 'is_featured', 'label' => 'Unggulan', 'description' => 'Tampilkan sebagai produk unggulan.', 'default' => false],
                        ['name' => 'is_popular', 'label' => 'Populer', 'description' => 'Tandai sebagai produk populer.', 'default' => false],
                        ['name' => 'is_bestseller', 'label' => 'Bestseller', 'description' => 'Tandai sebagai produk terlaris.', 'default' => false],
                    ] as $flag)
                        <div>
                            <input type="hidden" name="{{ $flag['name'] }}" value="0">
                            <label for="{{ $flag['name'] }}" class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-background/60 p-3.5">
                                <input
                                    id="{{ $flag['name'] }}"
                                    name="{{ $flag['name'] }}"
                                    type="checkbox"
                                    value="1"
                                    class="form-checkbox mt-0.5"
                                    @checked(old($flag['name'], $product->{$flag['name']} ?? $flag['default']))
                                >
                                <span>
                                    <span class="block text-sm font-medium text-ink">{{ $flag['label'] }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $flag['description'] }}</span>
                                </span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </x-shared.card>

            <x-shared.card title="Urutan & SEO" description="Urutan tampilan dan metadata mesin pencari." icon="search">
                <div class="space-y-5">
                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$product->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                    <x-shared.input
                        name="meta_title"
                        label="Meta Title"
                        :value="$product->meta_title ?? ''"
                        maxlength="255"
                        placeholder="Judul untuk mesin pencari (opsional)"
                    />
                    <x-shared.textarea
                        name="meta_description"
                        label="Meta Description"
                        :value="$product->meta_description ?? ''"
                        rows="3"
                        maxlength="500"
                        placeholder="Deskripsi singkat untuk mesin pencari (opsional)"
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Aksi">
                <div class="space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Produk' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.products.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </x-shared.card>
        </aside>
    </div>
</form>
