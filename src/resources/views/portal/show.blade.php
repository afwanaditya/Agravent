@php
    $heading = $promotion?->judul_promosi ?? $event->nama_event;
    $isCancelled = $event->isCancelled();
    $isChanged = $event->hasChangedSchedule();
    $location = $event->location;
    $mapUrl = 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => "{$location->nama_lokasi}, {$location->alamat}, {$location->kecamatan}"]);
    $container = 'mx-auto max-w-7xl px-5 sm:px-8';

    // Tanda bintang dipakai x-title sebagai penanda huruf serif, jadi yang ada di nama event diganti.
    $words = explode(' ', str_replace('*', '∗', Str::squish($heading)));
    $lastWord = array_pop($words);
    $titleText = trim(implode(' ', $words)." *{$lastWord}*");

    // Persentase lebar kolom agar judul muat tiga baris dan kata terpanjangnya tidak terpotong.
    $longestWord = max(array_map(mb_strlen(...), [...$words, $lastWord]));
    $titleWidth = round(min(370 / max(1, mb_strlen($heading)), 140 / max(1, $longestWord)), 2);
@endphp

<x-layouts.portal :title="$heading">
    @if ($isCancelled || $isChanged)
        <div @class(['border-y-2 border-ink', 'bg-danger-soft text-danger-text' => $isCancelled, 'bg-warning-soft text-ink' => $isChanged])>
            <p class="{{ $container }} py-4">
                <strong>{{ $isCancelled ? 'Dibatalkan' : 'Jadwal berubah' }}.</strong>
                {{ $isCancelled ? 'Event ini tidak jadi diselenggarakan.' : 'Periksa jadwal terbaru di halaman ini.' }}
                <a href="#pengumuman" class="focus-ring rounded-sm font-semibold underline underline-offset-4">Baca pengumumannya</a>
            </p>
        </div>
    @endif

    <article class="{{ $container }} pt-6 pb-20 sm:pt-8 sm:pb-28">
        <x-button variant="secondary" :href="route('portal.search', ['bulan' => $event->tanggal_mulai->format('Y-m')])">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4"><path d="M20 12H4m6-6-6 6 6 6" /></svg>
            Kembali ke kalender
        </x-button>

        <div class="mt-10 grid items-end gap-x-10 gap-y-6 lg:grid-cols-[1fr_auto]">
            <div class="@container min-w-0">
                <x-title variant="public" :text="$titleText" size="leading-[0.9] tracking-[-0.05em] wrap-break-word" style="font-size: clamp(1.75rem, {{ $titleWidth }}cqw, 9rem)" />
                @if ($heading !== $event->nama_event)
                    <p data-animasi="hero" class="mt-5 text-lg text-body">{{ $event->nama_event }}</p>
                @endif
            </div>
            <div data-animasi="hero" class="flex flex-wrap gap-2 lg:flex-col lg:items-end">
                <span class="inline-flex items-center rounded-full border-2 border-ink px-3 py-1 text-[13px] leading-5 font-semibold">{{ $event->category->nama_kategori }}</span>
                @if (! $isCancelled && $event->hasApprovedPermit())
                    <x-badge status="disetujui">Izin disetujui Dinas</x-badge>
                @endif
            </div>
        </div>

        <div class="mt-16 grid gap-x-16 gap-y-12 lg:grid-cols-2">
            <x-public.event-gallery :photos="$promotion?->poster_path ? [['src' => $promotion->posterUrl(), 'alt' => 'Poster '.$event->nama_event]] : []" class="w-full max-w-xl">
                <x-sticker :text="$event->dateRangeLabel()"><span class="font-serif text-5xl leading-none">{{ $event->tanggal_mulai->day }}</span></x-sticker>
            </x-public.event-gallery>

            <div class="min-w-0">
                <p data-animasi="hero" class="text-[21px] leading-relaxed whitespace-pre-line wrap-break-word">{{ $promotion?->deskripsi_publik ?? $event->deskripsi }}</p>

                <dl data-animasi="hero" class="mt-10 border-t-2 border-ink [&_dd]:min-w-0 [&_dd]:font-semibold [&_dd]:wrap-break-word [&_dt]:pt-1 [&_dt]:text-xs [&_dt]:font-medium [&_dt]:tracking-[0.12em] [&_dt]:text-body [&_dt]:uppercase [&>div]:grid [&>div]:grid-cols-[7.5rem_1fr] [&>div]:gap-4 [&>div]:border-b [&>div]:border-line-strong [&>div]:py-4 sm:[&>div]:grid-cols-[10rem_1fr]">
                    <div><dt>Tanggal</dt><dd @class(['line-through' => $isCancelled])>{{ $event->dateRangeLabel() }}</dd></div>
                    <div><dt>Waktu</dt><dd @class(['tabular-nums', 'line-through' => $isCancelled])>{{ $event->waktu_mulai }}–{{ $event->waktu_selesai }} WIB</dd></div>
                    <div>
                        <dt>Lokasi</dt>
                        <dd>{{ $location->nama_lokasi }}<span class="mt-0.5 block text-sm font-normal text-body">{{ $location->alamat }}, {{ $location->kecamatan }}</span></dd>
                    </div>
                    <div><dt>Penyelenggara</dt><dd>{{ $event->organizer->nama_organisasi }}</dd></div>
                </dl>

                <div data-animasi="hero" class="mt-8 flex flex-wrap items-center gap-3">
                    <x-button :href="$mapUrl" target="_blank" rel="noopener">Buka di peta<span class="sr-only"> (tab baru)</span></x-button>
                    <x-button variant="secondary" type="button" hidden data-bagikan="{{ route('portal.event', $event) }}">Bagikan</x-button>
                    <p role="status" data-bagikan-status class="text-sm text-body"></p>
                </div>

                @if ($promotion)
                    <section aria-labelledby="info-pelaksanaan" class="mt-12">
                        <h2 id="info-pelaksanaan" class="text-[26px] font-semibold tracking-[-0.03em]">Info pelaksanaan</h2>
                        <p class="mt-3 max-w-prose leading-relaxed whitespace-pre-line wrap-break-word">{{ $promotion->info_pelaksanaan }}</p>
                    </section>
                @endif

                <section id="pengumuman" aria-labelledby="judul-pengumuman" class="mt-12 scroll-mt-6 rounded-card bg-ink p-7 text-cream sm:p-8">
                    <h2 id="judul-pengumuman" class="text-3xl font-semibold tracking-[-0.03em]">Pengumuman <em class="font-serif font-normal text-accent italic">terakhir</em></h2>
                    @if ($isCancelled || $isChanged)
                        <h3 class="mt-5 font-semibold">{{ $isCancelled ? 'Event dibatalkan' : 'Perubahan jadwal' }}</h3>
                        @if ($event->alasan_perubahan)
                            <p class="mt-1 leading-relaxed whitespace-pre-line wrap-break-word text-on-ink">{{ $event->alasan_perubahan }}</p>
                        @endif
                    @else
                        <p class="mt-4 text-on-ink">Belum ada perubahan jadwal.</p>
                    @endif
                </section>
            </div>
        </div>
    </article>

    @if ($relatedEvents->isNotEmpty())
        <section aria-labelledby="event-lainnya" class="{{ $container }} pb-20 sm:pb-28">
            <x-title id="event-lainnya" as="h2" variant="public" text="Event *lainnya*" size="text-[clamp(3.25rem,9vw,8rem)] leading-[0.88] tracking-[-0.05em]" />
            <ul class="mt-10 grid gap-x-6 gap-y-10 md:grid-cols-3">
                @foreach ($relatedEvents as $related)
                    <li>
                        <a href="{{ route('portal.event', $related) }}" class="poster-hover focus-ring block rounded-[22px]">
                            <x-photo :src="$related->livePromotion()?->posterUrl()" alt="" ratio="4/3" :tone="$loop->even ? 'primary-deep' : 'primary'" />
                            <h3 class="mt-4 text-[22px] leading-tight font-semibold tracking-[-0.03em] wrap-break-word">{{ $related->nama_event }}</h3>
                            <p class="mt-1.5 text-body">{{ $related->dateRangeLabel() }} · {{ $related->location->nama_lokasi }}</p>
                            @if ($related->isCompleted())
                                <x-badge status="draf" class="mt-3">Selesai</x-badge>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.portal>
