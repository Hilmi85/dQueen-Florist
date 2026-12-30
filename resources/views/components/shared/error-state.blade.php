@props([
    'title' => 'Terjadi kesalahan',
    'description' => 'Silakan coba lagi beberapa saat lagi.',
    'icon' => 'triangle-alert',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-red-200 bg-red-50 px-6 py-10 text-center text-red-800']) }} role="alert">
    <div class="flex size-12 items-center justify-center rounded-full bg-red-100 text-danger">
        <x-icon :name="$icon" :size="22" />
    </div>
    <h2 class="mt-4 text-base font-semibold">{{ $title }}</h2>
    <p class="mt-1.5 max-w-sm text-sm text-red-700">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            {{ $slot }}
        </div>
    @endif
</div>
