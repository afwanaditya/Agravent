@props(['event', 'linked' => false])

<dl class="grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 [&_dd]:mt-0.5 [&_dt]:text-stone-600">
    <div>
        <dt>Nama event</dt>
        <dd class="font-medium">
            @if ($linked)
                <a href="{{ route('event.show', $event) }}" class="text-teal-800 hover:underline">{{ $event->nama_event }}</a>
            @else
                {{ $event->nama_event }}
            @endif
        </dd>
    </div>
    <div><dt>Penyelenggara</dt><dd>{{ $event->organizer->nama_organisasi }}</dd></div>
    <div><dt>Tanggal</dt><dd>{{ $event->tanggal_mulai->format('d/m/Y') }} s.d. {{ $event->tanggal_selesai->format('d/m/Y') }}</dd></div>
    <div><dt>Waktu</dt><dd>{{ $event->waktu_mulai }} s.d. {{ $event->waktu_selesai }} WIB</dd></div>
    <div><dt>Lokasi</dt><dd>{{ $event->location->nama_lokasi }}, {{ $event->location->kecamatan }}</dd></div>
    <div><dt>Kategori</dt><dd>{{ $event->category->nama_kategori }}</dd></div>
</dl>
