@props(['event', 'animation' => 'baris'])

<li data-animasi="{{ $animation }}" class="min-w-0">
    <a href="{{ route('portal.event', $event) }}" class="flex h-full flex-col overflow-hidden rounded-card bg-white transition-[translate,box-shadow] duration-350 hover:shadow-card motion-safe:hover:-translate-y-1.5">
        <div class="relative h-[190px] shrink-0">
            <x-event-poster :event="$event" :promotion="$event->livePromotion()" />
            <div class="absolute bottom-3 left-3 rounded-xl bg-cream px-3 py-2 text-ink">
                <span class="block text-3xl leading-none font-bold tracking-[-0.04em] tabular-nums">{{ $event->tanggal_mulai->day }}</span>
                <span class="mt-0.5 block text-xs font-medium">{{ $event->tanggal_mulai->locale('id')->translatedFormat('M Y') }}</span>
            </div>
        </div>
        <div class="flex flex-1 flex-col p-5">
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex items-center rounded-full bg-success-soft px-3 py-1 text-sm font-semibold text-primary">{{ $event->category->nama_kategori }}</span>
                <x-public-event-label :event="$event" />
            </div>
            <h3 class="mt-3 text-xl leading-snug font-semibold tracking-[-0.02em] wrap-break-word">{{ $event->nama_event }}</h3>
            <p @class(['mt-2 text-sm font-medium', 'line-through' => $event->isCancelled()])>{{ $event->dateRangeLabel() }}</p>
            <p class="mt-1 text-sm text-muted">{{ $event->location->nama_lokasi }}</p>
        </div>
    </a>
</li>
