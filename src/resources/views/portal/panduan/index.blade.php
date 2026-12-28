<x-layouts.portal title="Panduan">
    <div class="mx-auto max-w-7xl px-5 pt-10 pb-20 sm:px-8">
        <h1 class="text-4xl font-bold tracking-[-0.04em] sm:text-6xl">Panduan</h1>
        @if ($guides->isEmpty())
            <p class="mt-4 text-muted">Belum ada panduan yang tersedia.</p>
        @else
            <x-guide-list :guides="$guides" route="portal.panduan.show" class="mt-8 max-w-3xl" />
        @endif
    </div>
</x-layouts.portal>
