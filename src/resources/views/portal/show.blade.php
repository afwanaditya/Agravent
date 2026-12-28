@php
    $heading = $promotion?->judul_promosi ?? $event->nama_event;
    $isCancelled = $event->isCancelled();
@endphp

<x-layouts.portal :title="$heading">
    <article class="mx-auto max-w-6xl px-4 pt-4 pb-16 sm:px-6 sm:pt-8">
        <a href="{{ route('beranda', ['bulan' => $event->tanggal_mulai->format('Y-m')]) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-teal-800 hover:underline">Kembali ke kalender</a>

        <div class="mt-2 grid gap-6 md:grid-cols-[2fr_3fr] md:gap-10">
            <div>
                @if ($promotion?->poster_path)
                    <img src="{{ $promotion->posterUrl() }}" alt="Poster {{ $event->nama_event }}" class="mx-auto max-h-[36rem] rounded-lg md:max-h-none md:w-full">
                @else
                    <div class="aspect-[16/9] overflow-hidden rounded-lg md:aspect-[4/5]"><x-event-poster :event="$event" /></div>
                @endif
            </div>

            <div class="min-w-0">
                <x-public-event-label :event="$event" class="mb-3 text-base" />
                <h1 data-animasi-hero class="text-3xl leading-tight font-semibold tracking-tight wrap-break-word sm:text-4xl">{{ $heading }}</h1>
                @if ($heading !== $event->nama_event)
                    <p class="mt-2 text-lg text-stone-700">{{ $event->nama_event }}</p>
                @endif

                @if ($event->alasan_perubahan && ($isCancelled || $event->hasChangedSchedule()))
                    <section aria-labelledby="alasan" @class(['mt-5 rounded-lg p-4', 'bg-red-50 text-red-950' => $isCancelled, 'bg-amber-100 text-amber-950' => ! $isCancelled])>
                        <h2 id="alasan" class="font-semibold">{{ $isCancelled ? 'Alasan pembatalan' : 'Alasan perubahan jadwal' }}</h2>
                        <p class="mt-1 whitespace-pre-line wrap-break-word">{{ $event->alasan_perubahan }}</p>
                    </section>
                @endif

                <dl class="mt-6 grid gap-x-8 gap-y-5 border-y border-stone-200 py-6 sm:grid-cols-2 [&_dd]:mt-0.5 [&_dt]:text-sm [&_dt]:text-stone-600">
                    <div><dt>Tanggal</dt><dd @class(['font-semibold', 'line-through' => $isCancelled])>{{ $event->dateRangeLabel() }}</dd></div>
                    <div><dt>Waktu</dt><dd @class(['font-semibold tabular-nums', 'line-through' => $isCancelled])>{{ $event->waktu_mulai }}–{{ $event->waktu_selesai }} WIB</dd></div>
                    <div>
                        <dt>Lokasi</dt>
                        <dd><span class="font-semibold">{{ $event->location->nama_lokasi }}</span><br>{{ $event->location->alamat }}, {{ $event->location->kecamatan }}</dd>
                    </div>
                    <div><dt>Kategori</dt><dd>{{ $event->category->nama_kategori }}</dd></div>
                    <div><dt>Penyelenggara</dt><dd>{{ $event->organizer->nama_organisasi }}</dd></div>
                </dl>

                <p class="mt-6 max-w-prose leading-relaxed whitespace-pre-line wrap-break-word">{{ $promotion?->deskripsi_publik ?? $event->deskripsi }}</p>

                @if ($promotion)
                    <h2 class="mt-8 text-xl font-semibold">Info pelaksanaan</h2>
                    <p class="mt-2 max-w-prose leading-relaxed whitespace-pre-line wrap-break-word">{{ $promotion->info_pelaksanaan }}</p>
                @endif
            </div>
        </div>
    </article>
</x-layouts.portal>
