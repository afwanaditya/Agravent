{{-- Daftar event untuk staf, kadis, dan penyelenggara. Di bawah 640px tiap baris menjadi kartu. --}}
@props(['events', 'conflictingIds' => [], 'empty' => 'Belum ada event.'])

@php
    $cell = 'max-sm:block sm:px-4 sm:py-3.5';
    $link = 'focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink';
@endphp

@if ($events->isEmpty())
    <p class="fade-up rounded-card border-2 border-ink bg-white px-6 py-10 text-center text-body">{{ $empty }}</p>
@else
    <div {{ $attributes->class('fade-up sm:overflow-hidden sm:rounded-card sm:border-2 sm:border-ink sm:bg-white') }}>
        <div class="sm:relative sm:overflow-x-auto" tabindex="0" role="region" aria-label="Daftar event">
            {{-- "role" menjaga arti tabel bagi pembaca layar saat tampil sebagai kartu. --}}
            <table role="table" class="w-full text-left text-[15px] max-sm:block sm:min-w-[940px]">
                <thead role="rowgroup" class="bg-ink text-[13px] tracking-[0.06em] text-cream uppercase max-sm:sr-only">
                    <tr role="row">
                        @foreach (['Event', 'Penyelenggara', 'Tanggal', 'Lokasi', 'Status'] as $header)
                            <th role="columnheader" scope="col" class="px-4 py-3.5 font-semibold">{{ $header }}</th>
                        @endforeach
                        <th role="columnheader" scope="col" class="px-4 py-3.5"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody role="rowgroup" class="max-sm:block max-sm:space-y-3 sm:divide-y sm:divide-line">
                    @foreach ($events as $event)
                        <tr role="row" class="fade-up hover:bg-cream motion-safe:transition-colors max-sm:block max-sm:space-y-2 max-sm:rounded-[20px] max-sm:border-2 max-sm:border-ink max-sm:bg-white max-sm:p-4" style="animation-delay: {{ min($loop->index, 8) * 60 }}ms">
                            <td role="cell" class="{{ $cell }}">
                                <a href="{{ route('event.show', $event) }}" class="font-bold wrap-anywhere hover:underline">{{ $event->nama_event }}</a>
                                <span class="mt-0.5 block text-[13px] text-body">{{ $event->latestPermit()?->nomor_pengajuan ?? 'Belum ada izin' }} · {{ $event->category->nama_kategori }}</span>
                            </td>
                            <td role="cell" class="{{ $cell }} wrap-anywhere">{{ $event->organizer->nama_organisasi }}</td>
                            <td role="cell" class="{{ $cell }} whitespace-nowrap tabular-nums">
                                {{ $event->shortDateRangeLabel() }}
                                <span class="mt-0.5 block text-[13px] text-body">{{ $event->waktu_mulai }} sampai {{ $event->waktu_selesai }} WIB</span>
                            </td>
                            <td role="cell" class="{{ $cell }}">
                                {{ $event->location->nama_lokasi }}
                                @if (in_array($event->id_event, $conflictingIds, true))
                                    <span class="block"><x-conflict-badge /></span>
                                @endif
                            </td>
                            <td role="cell" class="{{ $cell }}"><x-badge :status="$event->displayStatus()" /></td>
                            <td role="cell" class="{{ $cell }} whitespace-nowrap">
                                <span class="flex gap-4 max-sm:-mb-2 sm:-my-2.5 sm:justify-end">
                                    @can('update', $event)
                                        <a href="{{ route('event.edit', $event) }}" class="{{ $link }}">Edit<span class="sr-only"> {{ $event->nama_event }}</span></a>
                                    @endcan
                                    <a href="{{ route('event.show', $event) }}" class="{{ $link }}">Lihat<span class="sr-only"> {{ $event->nama_event }}</span></a>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
