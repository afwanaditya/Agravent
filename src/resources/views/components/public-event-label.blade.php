@props(['event'])

@if ($event->isCancelled())
    <span {{ $attributes->class('inline-block rounded bg-red-700 px-2.5 py-1 text-sm font-semibold text-white') }}>Dibatalkan</span>
@elseif ($event->hasChangedSchedule())
    <span {{ $attributes->class('inline-block rounded bg-amber-300 px-2.5 py-1 text-sm font-semibold text-amber-950') }}>Jadwal Berubah</span>
@endif
