@extends('layouts.admin')

@section('title', 'Pengaturan Usaha')

@section('content')
    @php
        $groupIconClasses = [
            'profile' => 'bg-primary-50 text-primary-600',
            'location' => 'bg-secondary-50 text-secondary-600',
            'contact' => 'bg-amber-50 text-warning',
            'social' => 'bg-sky-50 text-info',
        ];
    @endphp

    <div class="space-y-6">
        <x-admin.page-header
            title="Pengaturan Usaha"
            description="Kelola informasi usaha, lokasi, kontak, dan media sosial yang tampil di website."
        />

        <form method="POST" action="{{ route('admin.business-settings.update') }}" class="space-y-6" novalidate>
            @csrf
            @method('PUT')

            <div class="grid gap-6 xl:grid-cols-2">
                @foreach ($groups as $groupKey => $group)
                    <x-shared.card
                        :title="$group['label']"
                        :description="$group['description']"
                        :icon="$group['icon']"
                        :icon-class="$groupIconClasses[$groupKey] ?? 'bg-primary-50 text-primary-600'"
                    >
                        <div class="space-y-5">
                            @foreach ($group['keys'] as $key)
                                @php
                                    $field = $fields[$key] ?? null;
                                @endphp
                                @if ($field)
                                    @if (($field['input'] ?? 'text') === 'textarea')
                                        <x-shared.textarea
                                            :name="$key"
                                            :label="$field['label']"
                                            :value="$settings[$key] ?? ''"
                                            :rows="$field['rows'] ?? 4"
                                            :required="$field['required']"
                                            :help="$field['hint'] ?? null"
                                        />
                                    @else
                                        <x-shared.input
                                            :name="$key"
                                            :type="$field['input'] ?? 'text'"
                                            :label="$field['label']"
                                            :value="$settings[$key] ?? ''"
                                            :required="$field['required']"
                                            :help="$field['hint'] ?? null"
                                        />
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    </x-shared.card>
                @endforeach
            </div>

            <div class="flex flex-col-reverse gap-3 rounded-2xl border border-line bg-surface p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs leading-relaxed text-muted">
                    Perubahan akan diterapkan pada website publik setelah disimpan. Kolom yang dikosongkan tidak ditampilkan.
                </p>
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <x-shared.button :href="route('admin.business-settings.index')" variant="outline" icon="rotate-ccw">
                        Batalkan Perubahan
                    </x-shared.button>
                    <x-shared.button type="submit" icon="save">
                        Simpan Pengaturan
                    </x-shared.button>
                </div>
            </div>
        </form>
    </div>
@endsection
