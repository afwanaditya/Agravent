@props(['guide', 'back'])

<div class="flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <h2 class="text-2xl font-bold tracking-[-0.03em] wrap-break-word">{{ $guide->judul_panduan }}</h2>
        <p class="mt-1 text-sm text-muted">Versi {{ $guide->versi }}, diperbarui {{ $guide->updated_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y') }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-5">
        <a href="{{ route('panduan.file', $guide) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center text-sm font-medium text-primary hover:underline">Buka di tab baru</a>
        <x-primary-button :href="route('panduan.download', $guide)">Unduh PDF</x-primary-button>
    </div>
</div>
<object data="{{ route('panduan.file', $guide) }}" type="application/pdf" aria-label="{{ $guide->judul_panduan }}" class="mt-5 h-[80vh] w-full rounded-card border border-line bg-white">
    <p class="p-6 text-muted">Browser ini tidak dapat menampilkan PDF di halaman. Buka di tab baru atau unduh lewat tombol di atas.</p>
</object>
<a href="{{ $back }}" class="mt-4 inline-flex min-h-11 items-center text-sm font-medium text-primary hover:underline">Kembali ke daftar panduan</a>
