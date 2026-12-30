@php
    $faq = $faq ?? null;
    $isEdit = $faq !== null;
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}"
    class="space-y-6"
    novalidate
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-shared.card title="Konten FAQ" description="Pertanyaan dan jawaban yang tampil di halaman FAQ publik." icon="circle-help">
                <div class="space-y-5">
                    <x-shared.input
                        name="question"
                        label="Pertanyaan"
                        :value="$faq->question ?? ''"
                        required
                        maxlength="500"
                        placeholder="Contoh: Berapa lama proses pembuatan buket?"
                    />
                    <x-shared.textarea
                        name="answer"
                        label="Jawaban"
                        :value="$faq->answer ?? ''"
                        rows="8"
                        maxlength="10000"
                        required
                        placeholder="Tuliskan jawaban yang jelas dan membantu..."
                    />
                </div>
            </x-shared.card>
        </div>

        <aside class="space-y-6">
            <x-shared.card title="Status & Urutan" description="Atur tampilan FAQ di website." icon="sliders-horizontal" icon-class="bg-amber-50 text-warning">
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
                                @checked(old('is_active', $faq->is_active ?? true))
                            >
                            <span>
                                <span class="block text-sm font-medium text-ink">Tampilkan FAQ</span>
                                <span class="mt-0.5 block text-xs text-muted">FAQ nonaktif tidak tampil di halaman publik.</span>
                            </span>
                        </label>
                    </div>

                    <x-shared.input
                        name="sort_order"
                        type="number"
                        label="Urutan"
                        :value="$faq->sort_order ?? 0"
                        min="0"
                        step="1"
                        help="Semakin kecil angkanya, semakin awal tampil."
                    />
                </div>
            </x-shared.card>

            <x-shared.card title="Aksi">
                <div class="space-y-2.5">
                    <x-shared.button type="submit" icon="save" class="w-full">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan FAQ' }}
                    </x-shared.button>
                    <x-shared.button :href="route('admin.faqs.index')" variant="outline" icon="x" class="w-full">
                        Batal
                    </x-shared.button>
                </div>
            </x-shared.card>
        </aside>
    </div>
</form>
