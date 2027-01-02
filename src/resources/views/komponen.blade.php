{{-- Halaman contoh desain versi 2. Hanya terdaftar di routes/web.php saat APP_ENV=local. --}}
@php
    $role = array_key_exists(request('peran'), config('peran')) ? request('peran') : 'staf_dinas';
    $statuses = ['diajukan', 'verifikasi', 'menunggu_keputusan', 'menunggu_validasi', 'belum_dibuat', 'perlu_revisi', 'revisi', 'disetujui', 'tervalidasi', 'terpublikasi', 'tayang', 'jadwal_berubah', 'dibatalkan', 'ditolak', 'draft', 'diarsipkan', 'nonaktif'];
    $colors = ['ink', 'primary', 'primary-deep', 'cream', 'accent', 'body', 'muted', 'on-ink', 'on-ink-muted', 'line-strong', 'line', 'day', 'success-soft', 'warning-soft', 'danger', 'danger-soft', 'danger-text'];
    $heading = 'mb-5 text-xl font-semibold tracking-[-0.02em]';
@endphp

<x-layouts.base title="Komponen" :scripts="['resources/js/portal.js']">
    <x-slot:head>
        <x-initial-animation-state />
        <meta name="robots" content="noindex">
    </x-slot:head>

    <x-public.ticker />
    <x-public.header active="beranda" />

    <main class="mx-auto max-w-7xl space-y-16 px-5 py-10 sm:px-8">
        <section class="relative">
            <x-title variant="public" :text="['Bulan *ini*', 'di Jogja']" />
            <p data-animasi="naik" class="mt-6 max-w-xl text-lg text-body">Judul publik naik per baris, lalu paragraf ini muncul dari bawah.</p>
            <div data-animasi="naik" class="mt-6 flex flex-wrap items-center gap-6">
                <x-sticker text="Event resmi Kota Yogyakarta"><span class="font-serif text-4xl italic">2027</span></x-sticker>
                <x-sticker text="Gratis" :size="120" />
            </div>
        </section>

        <section>
            <h2 class="{{ $heading }}">Judul staf</h2>
            <x-title as="h3" text="Kelola *event*" />
        </section>

        <section>
            <h2 class="{{ $heading }}">Warna</h2>
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($colors as $color)
                    <li class="text-sm"><span class="mb-1 block h-14 rounded-xl border border-line-strong" style="background: var(--color-{{ $color }}, #f0f)"></span>{{ $color }}</li>
                @endforeach
            </ul>
        </section>

        <section>
            <h2 class="{{ $heading }}">Tombol</h2>
            <div class="flex flex-wrap gap-4">
                <x-button type="button">Utama</x-button>
                <x-button type="button" variant="secondary">Sekunder</x-button>
                <x-button type="button" variant="accent">Accent</x-button>
                <x-button :href="route('komponen')" variant="secondary">Tautan</x-button>
                <x-button type="button" disabled>Nonaktif</x-button>
                <x-button type="button" variant="secondary" aria-label="Berikutnya" class="px-2!">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="M5 12h14m-6-6 6 6-6 6" /></svg>
                </x-button>
            </div>
        </section>

        <section>
            <h2 class="{{ $heading }}">Form pil</h2>
            <form action="{{ route('komponen') }}" class="form-pill flex max-w-xl items-center gap-2 rounded-full border-2 border-ink bg-white p-1">
                <label for="contoh-cari" class="sr-only">Cari event</label>
                <input id="contoh-cari" name="q" type="search" placeholder="Cari event" class="min-h-11 min-w-0 flex-1 rounded-full px-5">
                <x-button>Cari</x-button>
            </form>
        </section>

        <section>
            <h2 class="{{ $heading }}">Badge</h2>
            <div class="flex flex-wrap gap-3">
                @foreach ($statuses as $status)
                    <x-badge :status="$status" />
                @endforeach
            </div>
        </section>

        <section>
            <h2 class="{{ $heading }}">Kartu dan foto</h2>
            <div class="grid gap-8 md:grid-cols-3">
                <x-card data-animasi="naik">
                    <x-photo ratio="16/10" radius="14px" />
                    <p class="mt-4 font-semibold">Kartu biasa, foto belum diisi</p>
                </x-card>
                <x-card :href="route('komponen')" data-animasi="naik">
                    <x-photo src="candi.jpg" alt="Candi di Yogyakarta" ratio="16/10" radius="14px" />
                    <p class="mt-4 font-semibold">Kartu tautan, naik saat hover</p>
                </x-card>
                <div class="px-4" data-animasi="naik">
                    <x-photo src="foto/tidak-ada.jpg" alt="Tidak tampil" ratio="4/3" :rotate="-3" tone="primary-deep" />
                    <p class="mt-6 font-semibold">Berkas tidak ada, miring -3 derajat</p>
                </div>
            </div>
        </section>
    </main>

    <div class="marquee border-y-2 border-ink bg-accent py-4 text-2xl font-semibold">
        <div class="marquee-track">
            @foreach ([false, true] as $isCopy)
                <p @if ($isCopy) aria-hidden="true" @endif>
                    @foreach (['Sekaten', 'Grebeg Syawal', 'Festival Kesenian', 'Wayang Jogja', 'Jogja Java Carnival', 'Pasar Kangen'] as $name)
                        <span class="mx-6">{{ $name }}</span><span aria-hidden="true" class="font-serif italic">/</span>
                    @endforeach
                </p>
            @endforeach
        </div>
    </div>

    <section class="mt-16">
        <div class="mx-auto max-w-7xl px-5 pb-5 sm:px-8">
            <h2 class="{{ $heading }}">Sidebar staf</h2>
            <nav aria-label="Pilih peran" class="flex flex-wrap gap-3">
                @foreach (config('peran') as $name => $item)
                    <x-button :href="route('komponen', ['peran' => $name]).'#sidebar'" :variant="$name === $role ? 'primary' : 'secondary'">{{ $item['label'] }}</x-button>
                @endforeach
            </nav>
        </div>
        <div class="lg:flex">
            <x-staff.sidebar :role="$role" :active="config('peran')[$role]['menu'][0]['route']" :badges="['verifikasi.index' => 4, 'staf_dinas.kategori.index' => 2, 'persetujuan.index' => 120, 'izin.index' => 1]" />
            <div class="min-w-0 flex-1 p-6 lg:p-10">
                <x-staff.menu-button class="mb-6" />
                <x-title as="h3" text="Kelola *event*" />
                <x-card class="fade-up mt-8">Isi halaman staf: fade-up CSS tanpa GSAP.</x-card>
            </div>
        </div>
    </section>

    <x-public.footer />
</x-layouts.base>
