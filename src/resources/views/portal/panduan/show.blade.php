<x-layouts.portal :title="$guide->judul_panduan">
    <div class="mx-auto max-w-6xl px-4 pt-8 pb-16 sm:px-6">
        <h1 class="sr-only">Panduan</h1>
        <x-guide-reader :guide="$guide" :back="route('portal.panduan.index')" />
    </div>
</x-layouts.portal>
