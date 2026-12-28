@props(['event', 'showsScheduled' => false])

@php($classes = 'inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold whitespace-nowrap')

@if ($event->isCancelled())
    <span {{ $attributes->class([$classes, 'bg-danger-soft text-danger-ink']) }}>Dibatalkan</span>
@elseif ($event->hasChangedSchedule())
    <span {{ $attributes->class([$classes, 'bg-accent text-ink']) }}>Jadwal Berubah</span>
@elseif ($showsScheduled)
    <span {{ $attributes->class([$classes, 'bg-success-soft text-primary']) }}>Terjadwal</span>
@endif
