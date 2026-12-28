@props(['paginator'])

@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="mt-4 flex items-center justify-between gap-4 text-sm">
        <p class="text-stone-600">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div class="flex gap-4 font-medium text-teal-800">
            @if ($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="flex min-h-11 items-center hover:underline">Sebelumnya</a>
            @endif
            @if ($paginator->nextPageUrl())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="flex min-h-11 items-center hover:underline">Berikutnya</a>
            @endif
        </div>
    </nav>
@endif
