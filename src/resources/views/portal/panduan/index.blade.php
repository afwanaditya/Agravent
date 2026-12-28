<x-layouts.portal title="Panduan">
    <div class="mx-auto max-w-6xl px-4 pt-8 pb-16 sm:px-6">
        <h1 class="text-3xl font-semibold tracking-tight">Panduan</h1>
        @if ($guides->isEmpty())
            <p class="mt-4 text-stone-700">Belum ada panduan yang tersedia.</p>
        @else
            <x-guide-list :guides="$guides" route="portal.panduan.show" class="mt-6 max-w-3xl" />
        @endif
    </div>
</x-layouts.portal>
