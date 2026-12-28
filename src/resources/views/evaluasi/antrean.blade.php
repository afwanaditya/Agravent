<x-layouts.dashboard title="Validasi Evaluasi">
    <p class="text-sm text-stone-600">Data evaluasi yang menunggu validasi.</p>

    <x-data-table :headers="['Event', 'Tanggal event', 'Penyelenggara', 'Dikirim oleh', 'Total pengunjung', 'Aksi']">
        @forelse ($evaluations as $evaluation)
            <tr>
                <td class="min-w-48 font-medium">{{ $evaluation->event->nama_event }}</td>
                <td class="whitespace-nowrap">{{ $evaluation->event->dateRangeLabel() }}</td>
                <td>{{ $evaluation->event->organizer->nama_organisasi }}</td>
                <td>{{ $evaluation->submitter->nama_lengkap }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $evaluation->formattedIndicator('total_pengunjung') }}</td>
                <td><a href="{{ route('evaluasi.show', $evaluation->event) }}" class="font-medium text-teal-800 hover:underline">Periksa</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-stone-600">Tidak ada data evaluasi yang menunggu validasi.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$evaluations" />
</x-layouts.dashboard>
