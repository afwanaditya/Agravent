<x-layouts.dashboard :title="$title">
    <nav aria-label="Tampilan" class="inline-flex overflow-hidden rounded-md border border-stone-300 bg-white text-sm font-medium text-teal-800">
        @foreach ($tabs as $tab)
            <a href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif
                @class(['px-3 py-1.5', 'bg-teal-800 text-white' => $tab['active'], 'hover:bg-stone-100' => ! $tab['active']])>{{ $tab['label'] }}</a>
        @endforeach
    </nav>

    <x-data-table :headers="['Nomor', 'Event', 'Tanggal event', 'Lokasi', 'Penyelenggara', 'Diajukan', 'Status']">
        @forelse ($permits as $permit)
            <tr>
                <td class="whitespace-nowrap">
                    <a href="{{ route('izin.show', $permit) }}" class="font-medium text-teal-800 hover:underline">{{ $permit->nomor_pengajuan }}</a>
                    <br><span class="text-stone-600">Versi {{ $permit->versi_pengajuan }}</span>
                </td>
                <td class="min-w-52">
                    <span class="font-medium">{{ $permit->event->nama_event }}</span>
                    <br><span class="text-stone-600">{{ $permit->event->category->nama_kategori }}</span>
                    @if ($conflictsByEvent->has($permit->id_event))
                        <div class="mt-1.5">
                            <x-conflict-badge />
                            <span class="text-amber-950">dengan
                                @foreach ($conflictsByEvent[$permit->id_event] as $conflict)
                                    <a href="{{ route('event.show', $conflict) }}" class="underline">{{ $conflict->nama_event }}</a>@unless ($loop->last), @endunless
                                @endforeach
                            </span>
                        </div>
                    @endif
                </td>
                <td class="whitespace-nowrap tabular-nums">
                    {{ $permit->event->tanggal_mulai->format('d/m/Y') }}
                    <br>s.d. {{ $permit->event->tanggal_selesai->format('d/m/Y') }}
                    <br><span class="text-stone-600">{{ $permit->event->waktu_mulai }} s.d. {{ $permit->event->waktu_selesai }}</span>
                </td>
                <td>{{ $permit->event->location->nama_lokasi }}</td>
                <td>{{ $permit->event->organizer->nama_organisasi }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $permit->tanggal_pengajuan->timezone('Asia/Jakarta')->format('d/m/Y') }}<br>{{ $permit->tanggal_pengajuan->timezone('Asia/Jakarta')->format('H:i') }} WIB</td>
                <td><x-permit-status :status="$permit->status_izin" /></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-stone-600">{{ $emptyText }}</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$permits" />
</x-layouts.dashboard>
