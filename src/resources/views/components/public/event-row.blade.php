@props(['event'])

@php($isMultiDay = ! $event->tanggal_mulai->isSameDay($event->tanggal_selesai))

<li data-animasi="baris" class="border-b border-line-strong">
    <a href="{{ route('portal.event', $event) }}" class="focus-ring grid grid-cols-[5.5rem_1fr] items-center gap-x-4 gap-y-3 py-5 transition-colors hover:bg-row-hover sm:px-3 md:grid-cols-[7rem_140px_1fr_auto] md:gap-x-8">
        <span class="self-start md:self-center">
            <span class="block text-[52px] leading-none font-bold tracking-[-0.05em] tabular-nums">{{ $event->tanggal_mulai->day }}</span>
            <span class="mt-1 block text-sm text-body">{{ $event->tanggal_mulai->locale('id')->translatedFormat('M Y') }}</span>
        </span>
        <x-photo :src="$event->livePromotion()?->posterUrl()" alt="" ratio="140/96" radius="12px" class="hidden w-[140px] md:block" />
        <span class="min-w-0">
            <span class="block text-[22px] leading-tight font-semibold tracking-[-0.03em] wrap-break-word md:text-[26px]">{{ $event->nama_event }}</span>
            <span class="mt-1 block text-body">{{ $event->category->nama_kategori }} · {{ $event->location->nama_lokasi }}</span>
            @if ($isMultiDay)
                <span class="mt-0.5 block text-sm text-body">{{ $event->dateRangeLabel() }}</span>
            @endif
        </span>
        <span class="col-start-2 flex flex-wrap gap-2 md:col-start-auto md:flex-col md:items-end">
            @if ($event->isCancelled())
                <x-badge status="dibatalkan" />
            @elseif ($event->hasChangedSchedule())
                <x-badge status="jadwal_berubah" />
            @endif
            @if ($event->isCompleted() && ! $event->isCancelled())
                <x-badge status="draf">Selesai</x-badge>
            @elseif (! $event->isCancelled() && ! $event->hasChangedSchedule())
                <x-badge status="disetujui">Terjadwal</x-badge>
            @endif
        </span>
    </a>
</li>
