@props(['event', 'conflicts'])

@if ($conflicts->isNotEmpty())
    <section aria-labelledby="benturan" {{ $attributes->class('rounded-[20px] border-2 border-danger bg-danger-soft p-5') }}>
        <h3 id="benturan" class="font-bold text-danger-text">Bentrok dengan {{ $conflicts->count() }} event lain di {{ $event->location->nama_lokasi }}</h3>
        <ul class="mt-2 space-y-3 text-[15px]">
            @foreach ($conflicts as $conflict)
                <li>
                    <a href="{{ route('event.show', $conflict) }}" class="font-semibold wrap-anywhere underline underline-offset-4">{{ $conflict->nama_event }}</a>
                    ({{ \App\Models\Event::STATUS_LABELS[$conflict->status_event] }})<br>
                    {{ $conflict->organizer->nama_organisasi }}, {{ $conflict->shortDateRangeLabel() }}, {{ $conflict->waktu_mulai }} sampai {{ $conflict->waktu_selesai }} WIB
                </li>
            @endforeach
        </ul>
    </section>
@endif
