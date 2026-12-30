@props(['paginator'])

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" {{ $attributes->merge(['class' => 'flex flex-col items-center justify-between gap-3 sm:flex-row']) }}>
        <p class="text-xs text-muted">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ number_format($paginator->total(), 0, ',', '.') }} data
        </p>
        <div>
            {{ $paginator->links() }}
        </div>
    </nav>
@endif
