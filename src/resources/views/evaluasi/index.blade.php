<x-layouts.dashboard title="Evaluasi Event">
    <p class="text-sm text-stone-600">Evaluasi dapat diisi setelah tanggal selesai event lewat.</p>

    <x-data-table :headers="['Nama event', 'Tanggal', 'Penyelenggara', 'Status evaluasi', 'Aksi']">
        @forelse ($events as $event)
            <tr>
                <td class="min-w-48 font-medium">{{ $event->nama_event }}</td>
                <td class="whitespace-nowrap">{{ $event->dateRangeLabel() }}</td>
                <td>{{ $event->organizer->nama_organisasi }}</td>
                <td>
                    @if ($event->evaluation)
                        <x-evaluation-status :status="$event->evaluation->status_validasi" />
                    @else
                        <span class="text-stone-600">Belum diisi</span>
                    @endif
                </td>
                <td class="font-medium whitespace-nowrap text-teal-800">
                    <span class="flex gap-4">
                        @if ($event->evaluation)
                            <a href="{{ route('evaluasi.show', $event) }}" class="hover:underline">Lihat</a>
                        @endif
                        @can('fillEvaluation', $event)
                            <a href="{{ route('evaluasi.edit', $event) }}" class="hover:underline">{{ $event->evaluation ? 'Edit' : 'Isi evaluasi' }}</a>
                        @endcan
                    </span>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-stone-600">Belum ada event yang sudah terlaksana.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$events" />
</x-layouts.dashboard>
