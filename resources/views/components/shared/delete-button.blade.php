@props([
    'action',
    'itemName' => 'data ini',
    'title' => 'Hapus data?',
    'description' => null,
    'buttonLabel' => 'Hapus',
])

@php
    $modalId = 'confirm-delete-'.uniqid();
@endphp

<div x-data="{ open: false }" class="inline-flex" @keydown.escape.window="open = false">
    <button
        type="button"
        @click="open = true"
        class="inline-flex items-center justify-center rounded-lg p-2 text-danger transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger"
        aria-label="Hapus {{ $itemName }}"
        title="Hapus"
    >
        <x-icon name="trash-2" :size="18" />
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}">
            <div class="absolute inset-0 bg-ink/45 backdrop-blur-sm" @click="open = false"></div>

            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="relative w-full max-w-md rounded-2xl border border-line bg-surface p-6 shadow-xl"
            >
                <div class="flex items-start gap-4">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-danger">
                        <x-icon name="triangle-alert" :size="22" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 id="{{ $modalId }}" class="text-base font-semibold text-ink">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm text-muted">
                            {{ $description ?? 'Tindakan ini akan menghapus '.$itemName.'. Pastikan data yang dipilih sudah benar.' }}
                        </p>
                    </div>
                    <button type="button" @click="open = false" class="-mr-1 -mt-1 rounded-lg p-1.5 text-muted transition hover:bg-primary-50 hover:text-ink" aria-label="Tutup dialog">
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                <form method="POST" action="{{ $action }}" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    @csrf
                    @method('DELETE')
                    <x-shared.button type="button" variant="outline" @click="open = false">Batal</x-shared.button>
                    <x-shared.button type="submit" variant="danger" icon="trash-2">{{ $buttonLabel }}</x-shared.button>
                </form>
            </div>
        </div>
    </template>
</div>
