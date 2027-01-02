@props(['event', 'linked' => false])

<dl {{ $attributes->class('grid gap-x-8 gap-y-4 text-[15px] sm:grid-cols-2 [&_dd]:mt-0.5 [&_dd]:font-semibold [&_dd]:wrap-anywhere [&_dt]:text-body') }}>
    <div>
        <dt>Nama event</dt>
        <dd>
            @if ($linked)
                <a href="{{ route('event.show', $event) }}" class="text-primary underline underline-offset-4 hover:text-ink">{{ $event->nama_event }}</a>
            @else
                {{ $event->nama_event }}
            @endif
        </dd>
    </div>
    <div><dt>Penyelenggara</dt><dd>{{ $event->organizer->nama_organisasi }}</dd></div>
    <div><dt>Tanggal</dt><dd>{{ $event->shortDateRangeLabel() }}</dd></div>
    <div><dt>Waktu</dt><dd>{{ $event->waktu_mulai }} sampai {{ $event->waktu_selesai }} WIB</dd></div>
    <div><dt>Lokasi</dt><dd>{{ $event->location->nama_lokasi }}, {{ $event->location->kecamatan }}</dd></div>
    <div><dt>Kategori</dt><dd>{{ $event->category->nama_kategori }}</dd></div>
</dl>
