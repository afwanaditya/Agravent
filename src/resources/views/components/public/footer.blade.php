{{-- Slot opsional untuk info tambahan, misalnya kredit foto. --}}
<footer {{ $attributes->class('bg-primary text-white') }}>
    <div class="mx-auto max-w-7xl px-5 pt-8 pb-6 sm:px-8">
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 text-sm">
            <p>
                <span class="font-semibold">Dinas Pariwisata Kota Yogyakarta</span>
                <span aria-hidden="true" class="mx-1">·</span>
                {{-- KLAIM IZIN (sementara netral sampai data izin lengkap). Teks asli: "Data event bersumber dari izin yang telah disetujui Dinas" --}}
                Kalender event resmi, dikelola langsung oleh Dinas
            </p>
            {{ $slot }}
        </div>
        <p aria-hidden="true" class="mt-6 pb-[0.06em] text-[clamp(80px,20vw,220px)] leading-none font-bold tracking-[-0.07em] whitespace-nowrap select-none">agravent<span class="text-accent">.</span></p>
    </div>
</footer>
