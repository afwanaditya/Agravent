@php
    $heading = $promotion?->judul_promosi ?? $event->nama_event;
    $isCancelled = $event->isCancelled();
    $location = $event->location;
    $mapUrl = 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => "{$location->nama_lokasi}, {$location->alamat}, {$location->kecamatan}"]);
@endphp

<x-layouts.portal :title="$heading">
    <article class="mx-auto max-w-7xl px-5 pt-6 pb-20 sm:px-8 sm:pt-10">
        <a href="{{ route('beranda', ['bulan' => $event->tanggal_mulai->format('Y-m')]) }}#kalender" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-field bg-white px-5 text-sm font-semibold transition-colors hover:bg-cream">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4"><path d="M20 12H4m6-6-6 6 6 6" /></svg>
            Kembali ke kalender
        </a>

        <div class="mt-6 grid gap-8 md:grid-cols-[5fr_7fr] md:gap-12 lg:gap-16">
            <div>
                <div data-animasi="tirai" class="aspect-[4/5] overflow-hidden rounded-[1.75rem]"><x-event-poster :event="$event" :promotion="$promotion" :lazy="false" /></div>
            </div>

            <div class="min-w-0">
                <div data-animasi="hero" class="flex flex-wrap gap-2">
                    <span class="inline-flex items-center rounded-full bg-success-soft px-3 py-1 text-sm font-semibold text-primary">{{ $event->category->nama_kategori }}</span>
                    @unless ($isCancelled)
                        <span class="inline-flex items-center rounded-full border border-primary px-3 py-1 text-sm font-semibold text-primary">Izin disetujui Dinas</span>
                    @endunless
                    <x-public-event-label :event="$event" />
                </div>

                <h1 data-animasi="hero" class="mt-5 text-4xl leading-[1.05] font-bold tracking-[-0.04em] wrap-break-word sm:text-5xl lg:text-6xl">{{ $heading }}</h1>
                @if ($heading !== $event->nama_event)
                    <p data-animasi="hero" class="mt-3 text-lg text-muted">{{ $event->nama_event }}</p>
                @endif

                <p data-animasi="hero" class="mt-6 max-w-prose text-lg leading-relaxed whitespace-pre-line wrap-break-word">{{ $promotion?->deskripsi_publik ?? $event->deskripsi }}</p>

                <dl data-animasi="hero" class="mt-8 grid gap-3 sm:grid-cols-2 [&_dd]:mt-1 [&_dt]:text-sm [&_dt]:text-muted [&>div]:min-w-0 [&>div]:rounded-card [&>div]:bg-white [&>div]:p-5 [&>div]:wrap-break-word">
                    <div><dt>Tanggal</dt><dd @class(['text-lg font-semibold', 'line-through' => $isCancelled])>{{ $event->dateRangeLabel() }}</dd></div>
                    <div><dt>Waktu</dt><dd @class(['text-lg font-semibold tabular-nums', 'line-through' => $isCancelled])>{{ $event->waktu_mulai }}–{{ $event->waktu_selesai }} WIB</dd></div>
                    <div>
                        <dt>Lokasi</dt>
                        <dd class="text-lg font-semibold">{{ $location->nama_lokasi }}</dd>
                        <dd class="text-sm text-muted">{{ $location->alamat }}, {{ $location->kecamatan }}</dd>
                    </div>
                    <div><dt>Penyelenggara</dt><dd class="text-lg font-semibold">{{ $event->organizer->nama_organisasi }}</dd></div>
                </dl>

                <div data-animasi="hero" class="mt-6 flex flex-wrap items-center gap-3">
                    <x-primary-button :href="$mapUrl" target="_blank" rel="noopener">Buka di peta<span class="sr-only"> (tab baru)</span></x-primary-button>
                    <button type="button" hidden data-bagikan="{{ route('portal.event', $event) }}" class="min-h-11 rounded-control border border-primary px-5 py-2 font-semibold text-primary transition-colors hover:bg-white">Bagikan</button>
                    <p role="status" data-bagikan-status class="text-sm text-muted"></p>
                </div>

                @if ($promotion)
                    <section aria-labelledby="info-pelaksanaan" class="mt-10">
                        <h2 id="info-pelaksanaan" class="text-2xl font-bold tracking-[-0.03em]">Info pelaksanaan</h2>
                        <p class="mt-3 max-w-prose leading-relaxed whitespace-pre-line wrap-break-word">{{ $promotion->info_pelaksanaan }}</p>
                    </section>
                @endif
            </div>
        </div>

        <section aria-labelledby="riwayat-pengumuman" data-animasi="baris" class="mt-12 rounded-card bg-white p-6 sm:mt-16 sm:p-8">
            <h2 id="riwayat-pengumuman" class="text-2xl font-bold tracking-[-0.03em]">Riwayat pengumuman</h2>
            @if ($isCancelled || $event->hasChangedSchedule())
                <div class="mt-5 flex items-start gap-4">
                    <span aria-hidden="true" @class(['mt-1.5 size-3 shrink-0 rounded-full', 'bg-danger' => $isCancelled, 'bg-accent' => ! $isCancelled])></span>
                    <div class="min-w-0">
                        <h3 class="font-semibold">{{ $isCancelled ? 'Event dibatalkan' : 'Perubahan jadwal' }}</h3>
                        @if ($event->alasan_perubahan)
                            <p class="mt-1 max-w-prose whitespace-pre-line wrap-break-word">{{ $event->alasan_perubahan }}</p>
                        @endif
                    </div>
                </div>
            @else
                <p class="mt-3 text-muted">Belum ada perubahan jadwal atau pembatalan.</p>
            @endif
        </section>
    </article>
</x-layouts.portal>
