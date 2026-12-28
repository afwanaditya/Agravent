@props(['event', 'conflicts'])

@if ($conflicts->isNotEmpty())
    <section aria-labelledby="benturan" {{ $attributes->class('rounded-md border border-amber-500 bg-amber-50 p-4 text-amber-950') }}>
        <h3 id="benturan" class="font-semibold">Bentrok dengan {{ $conflicts->count() }} event lain di {{ $event->location->nama_lokasi }}</h3>
        <ul class="mt-2 space-y-3 text-sm">
            @foreach ($conflicts as $conflict)
                <li>
                    <a href="{{ route('event.show', $conflict) }}" class="font-medium underline">{{ $conflict->nama_event }}</a>
                    ({{ \App\Models\Event::STATUS_LABELS[$conflict->status_event] }})<br>
                    {{ $conflict->organizer->nama_organisasi }}, {{ $conflict->tanggal_mulai->format('d/m/Y') }} s.d. {{ $conflict->tanggal_selesai->format('d/m/Y') }}, {{ $conflict->waktu_mulai }} s.d. {{ $conflict->waktu_selesai }} WIB
                </li>
            @endforeach
        </ul>
    </section>
@endif
