@props(['event'])

<li data-animasi="baris" class="border-b border-field">
    <a href="{{ route('portal.event', $event) }}" class="group grid gap-x-8 gap-y-2 py-5 sm:grid-cols-[13rem_1fr_auto] sm:items-center">
        <span @class(['text-sm font-medium text-muted sm:text-base', 'line-through' => $event->isCancelled()])>{{ $event->dateRangeLabel() }}</span>
        <span class="min-w-0">
            <span class="block text-xl leading-snug font-semibold tracking-[-0.02em] wrap-break-word decoration-2 underline-offset-4 group-hover:underline">{{ $event->nama_event }}</span>
            <span class="mt-1 block text-muted">{{ $event->location->nama_lokasi }}</span>
        </span>
        <x-public-event-label :event="$event" shows-scheduled class="justify-self-start" />
    </a>
</li>
