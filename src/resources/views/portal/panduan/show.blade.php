<x-layouts.portal :title="$guide->judul_panduan">
    <div class="mx-auto max-w-7xl px-5 pt-10 pb-20 sm:px-8">
        <h1 class="sr-only">Panduan</h1>
        <x-guide-reader :guide="$guide" :back="route('portal.panduan.index')" />
    </div>
</x-layouts.portal>
