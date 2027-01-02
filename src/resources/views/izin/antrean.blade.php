@php
    $cell = 'max-sm:block sm:px-4 sm:py-3.5';
    $link = 'focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink';
    $isStaff = auth()->user()->hasRole('staf_dinas');
@endphp

<x-layouts.dashboard :title="$title" :heading="Str::before($title, ' ').' *izin*'"
    :kicker="$isStaff ? 'Staf Dinas · Pengajuan izin dari penyelenggara' : 'Kepala Dinas · Pengajuan izin yang sudah diverifikasi'">
    <nav aria-label="Tampilan" class="mb-6 flex w-fit max-w-full rounded-full border-2 border-ink bg-white">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif
                @class(['focus-ring inline-flex min-h-11 items-center rounded-full px-5 text-center leading-5 font-semibold motion-safe:transition-colors motion-safe:duration-250 max-sm:px-4', 'bg-ink text-cream' => $tab['active'], 'hover:bg-line' => ! $tab['active']])>{{ $tab['label'] }}</a>
        @endforeach
    </nav>

    @if ($permits->isEmpty())
        <p class="fade-up rounded-card border-2 border-ink bg-white px-6 py-10 text-center text-body">{{ $emptyText }}</p>
    @else
        <div class="fade-up sm:overflow-hidden sm:rounded-card sm:border-2 sm:border-ink sm:bg-white">
            <div class="sm:relative sm:overflow-x-auto" tabindex="0" role="region" aria-label="Daftar pengajuan izin">
                {{-- Di bawah 640px tiap baris menjadi kartu; "role" menjaga artinya sebagai tabel bagi pembaca layar. --}}
                <table role="table" class="w-full text-left text-[15px] max-sm:block sm:min-w-[940px]">
                    <thead role="rowgroup" class="bg-ink text-[13px] tracking-[0.06em] text-cream uppercase max-sm:sr-only">
                        <tr role="row">
                            @foreach (['Pengajuan', 'Tanggal event', 'Lokasi', 'Diajukan', 'Status'] as $header)
                                <th role="columnheader" scope="col" class="px-4 py-3.5 font-semibold">{{ $header }}</th>
                            @endforeach
                            <th role="columnheader" scope="col" class="px-4 py-3.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup" class="max-sm:block max-sm:space-y-3 sm:divide-y sm:divide-line">
                        @foreach ($permits as $permit)
                            @php($event = $permit->event)
                            <tr role="row" class="fade-up hover:bg-cream motion-safe:transition-colors max-sm:block max-sm:space-y-2 max-sm:rounded-[20px] max-sm:border-2 max-sm:border-ink max-sm:bg-white max-sm:p-4" style="animation-delay: {{ min($loop->index, 8) * 60 }}ms">
                                <td role="cell" class="{{ $cell }}">
                                    <a href="{{ route('izin.show', $permit) }}" class="font-bold wrap-anywhere hover:underline">{{ $event->nama_event }}</a>
                                    <span class="mt-0.5 block text-[13px] wrap-anywhere text-body">{{ $permit->nomor_pengajuan }} · {{ $event->organizer->nama_organisasi }}</span>
                                    <span class="block text-[13px] text-body">Versi {{ $permit->versi_pengajuan }} · {{ $event->category->nama_kategori }}</span>
                                </td>
                                <td role="cell" class="{{ $cell }} whitespace-nowrap tabular-nums">
                                    {{ $event->shortDateRangeLabel() }}
                                    <span class="mt-0.5 block text-[13px] text-body">{{ $event->waktu_mulai }} sampai {{ $event->waktu_selesai }} WIB</span>
                                </td>
                                <td role="cell" class="{{ $cell }}">
                                    {{ $event->location->nama_lokasi }}
                                    @if ($conflictsByEvent->has($event->id_event))
                                        <span class="block text-[13px] wrap-anywhere text-body">
                                            <x-conflict-badge />
                                            dengan
                                            @foreach ($conflictsByEvent[$event->id_event] as $conflict)
                                                <a href="{{ route('event.show', $conflict) }}" class="underline underline-offset-2 hover:text-ink">{{ $conflict->nama_event }}</a>@unless ($loop->last), @endunless
                                            @endforeach
                                        </span>
                                    @endif
                                </td>
                                <td role="cell" class="{{ $cell }} whitespace-nowrap tabular-nums"><span class="sm:hidden">Diajukan </span>{{ \App\Models\Event::shortDate($permit->tanggal_pengajuan->timezone('Asia/Jakarta')) }}</td>
                                <td role="cell" class="{{ $cell }}"><x-permit-status :status="$permit->status_izin" /></td>
                                <td role="cell" class="{{ $cell }} whitespace-nowrap">
                                    <span class="flex max-sm:-mb-2 sm:-my-2.5 sm:justify-end">
                                        <a href="{{ route('izin.show', $permit) }}" class="{{ $link }}">{{ auth()->user()->canAny(['verify', 'decide'], $permit) ? 'Periksa' : 'Lihat' }}<span class="sr-only"> {{ $event->nama_event }}</span></a>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <x-pagination :paginator="$permits" />
</x-layouts.dashboard>
