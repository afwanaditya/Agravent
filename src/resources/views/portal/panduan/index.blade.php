<x-layouts.portal title="Panduan">
    <div class="mx-auto max-w-7xl overflow-hidden px-5 pt-10 pb-24 sm:px-8 sm:pt-14">
        <x-title variant="public" :text="['Panduan', '*pengguna*']" size="text-[clamp(64px,11vw,150px)] leading-[0.86] tracking-[-0.055em]" />

        @if ($guides->isEmpty())
            <div data-animasi="naik" class="mt-12 border-y border-line-strong py-12">
                <p class="text-2xl font-semibold tracking-[-0.03em]">Belum ada panduan yang tersedia</p>
                <p class="mt-2 max-w-xl text-body">Panduan akan tampil di sini setelah diterbitkan Dinas. Sementara itu, jadwal event tetap bisa dilihat di kalender.</p>
                <x-button :href="route('portal.search')" class="mt-6">Buka kalender</x-button>
            </div>
        @else
            <ul class="mt-12 border-t border-line-strong">
                @foreach ($guides as $guide)
                    <li data-animasi="baris" class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4 border-b border-line-strong py-6 sm:px-3">
                        <div class="min-w-0">
                            <h2 class="text-[22px] leading-tight font-semibold tracking-[-0.03em] wrap-break-word md:text-[26px]">{{ $guide->judul_panduan }}</h2>
                            <p class="mt-1 text-body">Untuk masyarakat umum · PDF · Versi {{ $guide->versi }}</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <x-button :href="route('portal.panduan.show', $guide)">Buka<span class="sr-only"> {{ $guide->judul_panduan }}</span></x-button>
                            <x-button variant="secondary" :href="route('panduan.download', $guide)">Unduh<span class="sr-only"> {{ $guide->judul_panduan }}</span></x-button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.portal>
