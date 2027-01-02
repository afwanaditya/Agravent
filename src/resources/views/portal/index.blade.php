@php
    $monthLabel = $month->locale('id')->translatedFormat('F Y');
    $monthName = $month->locale('id')->translatedFormat('F');
    $homeUrl = fn (?\Carbon\CarbonImmutable $target, int|string|null $category) => route('beranda', array_filter([
        'bulan' => $target?->format('Y-m'),
        'kategori' => $category,
    ]));
    $shownEvents = $events->isNotEmpty() ? $events : $nearestEvents;
    $shownMonth = $isCurrentMonth ? null : $month;

    $collage = $collageEvents
        ->map(fn ($event) => ['src' => $event->promotion->posterUrl(), 'alt' => "Poster {$event->nama_event}"])
        ->push(['src' => 'candi.jpg', 'alt' => 'Menara candi'])
        ->pad(3, ['src' => null, 'alt' => ''])
        ->take(3)
        ->values();
    $collageStyles = [
        ['position' => 'top-0 left-0 w-[58%]', 'rotate' => -4, 'tone' => 'primary', 'class' => ''],
        ['position' => 'top-[16%] right-0 w-[54%]', 'rotate' => 3, 'tone' => 'primary-deep', 'class' => 'border-6 border-cream'],
        ['position' => 'bottom-0 left-[12%] w-[50%]', 'rotate' => -2, 'tone' => 'primary', 'class' => 'border-6 border-cream'],
    ];
    $usesTemplePhoto = $collage->contains('src', 'candi.jpg');

    // Diulang sampai minimal 12 nama dan berjumlah genap, agar pita penuh dan pemisahnya berselang-seling.
    $marqueeNames = $categoryOptions->values();
    while ($marqueeNames->isNotEmpty() && ($marqueeNames->count() < 12 || $marqueeNames->count() % 2 !== 0)) {
        $marqueeNames = $marqueeNames->concat($categoryOptions->values());
    }

    $pastLayout = match ($pastEvents->count()) {
        1 => ['col-span-2 row-span-2 md:col-span-4'],
        2 => ['col-span-2 row-span-2', 'col-span-2 row-span-2'],
        3 => ['col-span-2 row-span-2', 'col-span-2', 'col-span-2'],
        default => ['col-span-2 row-span-2', '', '', 'col-span-2'],
    };

    // Kotak kategori terakhir melebar mengisi sisa kolom di barisnya.
    $categoryColumns = max(1, min(5, $categories->count()));
    $lastSpan = fn (int $columns): int => $columns - (max(1, $categories->count()) - 1) % $columns;

    $sectionTitle = 'text-[clamp(3.25rem,9vw,8rem)] leading-[0.88] tracking-[-0.05em]';
    $container = 'mx-auto max-w-7xl px-5 sm:px-8';
    $hasCalendarEvents = collect($weeks)->contains(fn (array $week): bool => $week['bars'] !== []);
@endphp

<x-layouts.portal title="Kalender Event {{ $monthLabel }}" :version="2">
    <div class="overflow-hidden">
        <div class="{{ $container }} grid items-center gap-x-10 gap-y-14 pt-8 pb-16 sm:pt-12 sm:pb-24 lg:grid-cols-[1.15fr_1fr]">
            <div class="min-w-0">
                <x-title variant="public" :text="['Jogja', '*selalu*', 'punya', 'acara']" dot size="text-[clamp(72px,12vw,168px)] leading-[0.86] tracking-[-0.055em]" />
                {{-- KLAIM IZIN (sementara netral sampai data izin lengkap). Teks asli: "Pameran, karnaval, festival, dan pasar kuliner di Kota Yogyakarta. Semua yang tampil di sini sudah mendapat izin Dinas." --}}
                <p data-animasi="hero" class="mt-8 max-w-xl text-xl leading-relaxed text-body">Pameran, karnaval, festival, dan pasar kuliner di Kota Yogyakarta, langsung dari Dinas Pariwisata.</p>
                <form method="GET" action="{{ route('portal.search') }}" role="search" data-form-pencarian data-animasi="hero" class="mt-8 max-w-xl">
                    <x-public.search-field placeholder="Cari event, misalnya karnaval" />
                    <a href="{{ route('portal.search') }}" class="focus-ring mt-2 ml-5 inline-flex min-h-11 items-center rounded-sm text-sm font-medium underline underline-offset-4 hover:decoration-2">Filter tanggal, kategori, dan lokasi</a>
                </form>
            </div>

            <div class="relative mx-auto aspect-[10/11] w-full max-w-[34rem]">
                @foreach ($collage as $photo)
                    @php($style = $collageStyles[$loop->index])
                    <div data-animasi="kolase" class="absolute {{ $style['position'] }}">
                        <x-photo :src="$photo['src']" :alt="$photo['alt']" ratio="4/5" :rotate="$style['rotate']" :tone="$style['tone']" :lazy="false" :priority="$loop->first" :class="$style['class']" />
                    </div>
                @endforeach
                <div data-animasi="kolase" class="absolute right-[4%] bottom-[2%]">
                    {{-- KLAIM IZIN (sementara netral sampai data izin lengkap). Teks asli: "Kalender resmi · Izin disetujui" --}}
                    <x-sticker text="Kalender resmi · Kota Yogyakarta">
                        <img src="{{ asset('logo-agravent.png') }}" alt="" width="2358" height="580" class="h-12 w-9 object-cover object-left">
                    </x-sticker>
                </div>
            </div>
        </div>
    </div>

    @if ($marqueeNames->isNotEmpty())
        <div aria-hidden="true" class="marquee border-y-2 border-ink bg-accent py-3 text-[44px] leading-tight font-bold tracking-[-0.03em] text-ink uppercase" style="--marquee-duration: 60s">
            <div class="marquee-track">
                @foreach ([1, 2] as $copy)
                    <p class="flex">
                        @foreach ($marqueeNames as $name)
                            <span class="whitespace-nowrap">{{ $name }}</span>
                            @if ($loop->odd)
                                <span class="mx-5 font-serif font-normal normal-case italic">dan</span>
                            @else
                                <span class="mx-5">·</span>
                            @endif
                        @endforeach
                    </p>
                @endforeach
            </div>
        </div>
    @endif

    {{-- id ini dipakai tautan "Akan datang" di halaman yang masih memakai desain lama. --}}
    <section id="akan-datang" aria-labelledby="judul-bulan" class="scroll-mt-6 overflow-hidden pt-20 sm:pt-28">
        <div class="{{ $container }} flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
            <x-title id="judul-bulan" as="h2" variant="public" :text="$isCurrentMonth ? 'Bulan *ini*' : $monthName.' *'.$month->year.'*'" :size="$sectionTitle" />
            @if ($events->isNotEmpty())
                <p class="text-sm text-body">Geser untuk melihat semua event {{ $monthLabel }}</p>
            @elseif ($nearestEvents->isNotEmpty())
                <p class="text-sm text-body">Belum ada event {{ $isCurrentMonth ? 'bulan ini' : "di {$monthLabel}" }} · Event terdekat</p>
            @endif
        </div>
        <ul class="mt-6 flex snap-x scroll-px-5 items-start gap-6 overflow-x-auto px-5 pt-5 pb-10 sm:scroll-px-[max(2rem,calc(50%-38rem))] sm:px-[max(2rem,calc(50%-38rem))]">
            @forelse ($shownEvents as $event)
                <li @class(['w-80 max-w-[82vw] shrink-0 snap-start', 'mt-12' => $loop->even])>
                    <a href="{{ route('portal.event', $event) }}" class="poster-hover focus-ring block rounded-2xl">
                        <x-photo :src="$event->livePromotion()?->posterUrl()" alt="" ratio="4/5" radius="16px" :tone="$loop->even ? 'primary-deep' : 'primary'" />
                        <span class="mt-4 flex items-start gap-4">
                            <span class="text-[56px] leading-[0.9] font-bold tracking-[-0.05em] tabular-nums">{{ $event->tanggal_mulai->day }}</span>
                            <span class="min-w-0">
                                <span class="block text-lg leading-snug font-semibold wrap-break-word">{{ $event->nama_event }}</span>
                                <span class="mt-1 block text-sm text-body">{{ $event->tanggal_mulai->locale('id')->translatedFormat($events->isEmpty() ? 'M Y' : 'M') }} · {{ $event->location->nama_lokasi }}</span>
                                @if ($event->isCancelled())
                                    <x-badge status="dibatalkan" class="mt-2" />
                                @elseif ($event->hasChangedSchedule())
                                    <x-badge status="jadwal_berubah" class="mt-2" />
                                @endif
                            </span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="flex min-h-[400px] w-[36rem] max-w-[82vw] shrink-0 snap-start flex-col items-start justify-end rounded-2xl border-2 border-ink bg-white p-6 sm:p-8">
                    <p class="text-3xl leading-tight font-semibold tracking-[-0.03em]">Belum ada event pada bulan ini.</p>
                </li>
            @endforelse
            <li @class(['w-80 max-w-[82vw] shrink-0 snap-start', 'mt-12' => $shownEvents->count() % 2 === 1])>
                <a href="{{ route('portal.search') }}" class="poster-hover focus-ring flex aspect-[4/5] flex-col rounded-2xl bg-ink p-7 text-cream">
                    <span class="font-semibold text-accent">Masih ada lagi</span>
                    <span class="mt-auto text-[40px] leading-none font-bold tracking-[-0.04em]">Buka kalender lengkap</span>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-6 size-10 text-accent"><path d="M4 12h16m-6-6 6 6-6 6" /></svg>
                </a>
            </li>
        </ul>
        @if ($events->isEmpty() && $nearestEvents->isNotEmpty())
            @php($nearestMonth = $nearestEvents->first()->tanggal_mulai)
            <div class="{{ $container }}">
                <x-button variant="secondary" :href="$homeUrl($nearestMonth->toImmutable(), $selectedCategory).'#kalender'">Lihat event {{ $nearestMonth->locale('id')->translatedFormat('F Y') }}</x-button>
            </div>
        @endif
    </section>

    <section id="kalender" aria-labelledby="judul-kalender" class="{{ $container }} scroll-mt-6 pt-16 sm:pt-24">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-6">
            <x-title id="judul-kalender" as="h2" variant="public" :text="['Kalender', '*'.$monthLabel.'*']" :size="$sectionTitle" />
            <x-public.month-nav
                :previous="$homeUrl($month->subMonth(), $selectedCategory).'#kalender'"
                :current="$homeUrl(null, $selectedCategory).'#kalender'"
                :next="$homeUrl($month->addMonth(), $selectedCategory).'#kalender'" />
        </div>

        <x-public.category-pills :options="$categoryOptions" :selected="$selectedCategory" :url="fn ($id) => $homeUrl($shownMonth, $id).'#kalender'" class="mt-8" />

        <x-public.calendar :month="$month" :weeks="$weeks" :today="$today" class="mt-6">
            @if ($selectedCategory !== null && ! $hasCalendarEvents)
                <p>Tidak ada event {{ $categoryOptions[$selectedCategory] }} di kalender ini. <a href="{{ route('portal.search', ['kategori' => $selectedCategory]) }}" class="focus-ring rounded-sm font-semibold text-primary underline underline-offset-4">Lihat semua bulan</a></p>
            @endif
        </x-public.calendar>
    </section>

    <section aria-label="Cara memakai kalender" class="{{ $container }} pt-20 sm:pt-28">
        <ol class="grid border-t-2 border-ink md:grid-cols-3">
            {{-- KLAIM IZIN (sementara netral sampai data izin lengkap). Teks asli: "Setiap event di sini sudah diperiksa dan disetujui Dinas Pariwisata." --}}
            @foreach ([
                ['Cari acaranya', 'Telusuri berdasarkan tanggal, kategori, atau lokasi. Tidak perlu daftar akun.'],
                ['Cek detailnya', 'Jadwal, lokasi, dan penyelenggara. Perubahan jadwal langsung diumumkan.'],
                ['Datang dengan tenang', 'Informasi di sini dikelola langsung oleh Dinas Pariwisata.'],
            ] as [$stepTitle, $stepText])
                <li @class(['py-8 md:px-8 md:py-10', 'md:pl-0' => $loop->first, 'border-t border-line-strong md:border-t-0 md:border-l' => ! $loop->first])>
                    <span aria-hidden="true" class="block font-serif text-[64px] leading-none text-primary italic">0{{ $loop->iteration }}</span>
                    <h2 class="mt-5 text-[26px] leading-tight font-semibold tracking-[-0.03em]">{{ $stepTitle }}</h2>
                    <p class="mt-2 max-w-sm text-base leading-relaxed text-body">{{ $stepText }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($categories->isNotEmpty())
        <section aria-labelledby="judul-kategori" class="{{ $container }} pt-16 pb-20 sm:pt-24 sm:pb-28">
            <x-title id="judul-kategori" as="h2" variant="public" text="Pilih *suasananya*" :size="$sectionTitle" />
            <ul class="mt-10 grid gap-5 sm:grid-cols-2 min-[56rem]:grid-cols-3 min-[75rem]:grid-cols-[repeat(var(--kolom),minmax(0,1fr))]" style="--kolom: {{ $categoryColumns }}">
                @foreach ($categories as $category)
                    <li @if ($loop->last) style="--sisa-2: {{ $lastSpan(2) }}; --sisa-3: {{ $lastSpan(3) }}; --sisa-lebar: {{ $lastSpan($categoryColumns) }}"
                        class="sm:[grid-column:span_var(--sisa-2)] min-[56rem]:[grid-column:span_var(--sisa-3)] min-[75rem]:[grid-column:span_var(--sisa-lebar)]" @endif>
                        <a href="{{ $homeUrl($shownMonth, $category->id_kategori) }}#kalender" class="focus-ring relative block h-[420px] min-[75rem]:h-[360px] overflow-hidden rounded-[20px]">
                            <x-photo :src="$category->latestEventWithPoster?->promotion->posterUrl()" alt="" ratio="auto" radius="0" :tone="$loop->even ? 'primary-deep' : 'primary'" class="photo-zoom h-full w-full" />
                            <span class="absolute inset-x-0 bottom-0 bg-ink/82 px-5 py-5 text-cream">
                                <span class="block text-[30px] leading-tight min-[75rem]:text-[26px] font-semibold tracking-[-0.03em] wrap-break-word">{{ $category->nama_kategori }}</span>
                                <span class="mt-1 block font-medium text-accent">{{ $category->events_count }} event</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($pastEvents->isNotEmpty())
        <section aria-labelledby="judul-berlalu" class="bg-ink py-20 sm:py-28">
            <div class="{{ $container }}">
                <x-title id="judul-berlalu" as="h2" variant="public" dark text="Yang sudah *berlalu*" :size="$sectionTitle" />
                <ul class="mt-10 grid auto-rows-[200px] grid-cols-2 gap-4 md:auto-rows-[260px] md:grid-cols-4">
                    @foreach ($pastEvents as $event)
                        <li class="{{ $pastLayout[$loop->index] }}">
                            <a href="{{ route('portal.event', $event) }}" class="focus-ring relative block h-full overflow-hidden rounded-[20px]">
                                <x-photo :src="$event->livePromotion()?->posterUrl()" alt="" ratio="auto" radius="0" :tone="$loop->even ? 'primary-deep' : 'primary'" class="photo-zoom h-full w-full" />
                                <span @class(['absolute inset-x-0 bottom-0 p-4 text-base leading-snug font-semibold wrap-break-word text-cream sm:p-5 sm:text-xl', 'bg-ink/82' => $event->has_poster])>{{ $event->nama_event }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($usesTemplePhoto)
        <x-slot:credit><p class="text-xs">Foto: Albertus Gilang Drigantoro Saputro / Unsplash</p></x-slot:credit>
    @endif
</x-layouts.portal>
