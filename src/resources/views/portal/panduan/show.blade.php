<x-layouts.portal :title="$guide->judul_panduan">
    <div class="mx-auto max-w-7xl px-5 pt-8 pb-24 sm:px-8">
        <a href="{{ route('portal.panduan.index') }}" class="focus-ring inline-flex min-h-11 items-center rounded-sm font-medium underline underline-offset-4 hover:decoration-2">Semua panduan</a>
        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
            <div class="min-w-0">
                <h1 class="text-[clamp(2.5rem,6vw,5rem)] leading-[0.95] font-bold tracking-[-0.05em] wrap-break-word">{{ $guide->judul_panduan }}</h1>
                <p class="mt-4 text-body">Untuk masyarakat umum · PDF · Versi {{ $guide->versi }} · Diperbarui {{ $guide->updated_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <x-button :href="route('panduan.download', $guide)">Unduh PDF</x-button>
                <x-button variant="secondary" :href="route('panduan.file', $guide)" target="_blank" rel="noopener">Buka di tab baru</x-button>
            </div>
        </div>
        <object data="{{ route('panduan.file', $guide) }}" type="application/pdf" aria-label="{{ $guide->judul_panduan }}" class="mt-8 h-[80vh] w-full rounded-card border border-line-strong bg-white">
            <p class="p-6 text-body">Browser ini tidak dapat menampilkan PDF di halaman. Buka di tab baru atau unduh lewat tombol di atas.</p>
        </object>
    </div>
</x-layouts.portal>
