<x-layouts.dashboard title="Pengajuan Izin">
    <x-primary-button :href="route('izin.create')">Ajukan izin</x-primary-button>

    <x-data-table :headers="['Nomor', 'Event', 'Tanggal pengajuan', 'Versi', 'Status']">
        @forelse ($permits as $permit)
            <tr>
                <td class="font-medium whitespace-nowrap"><a href="{{ route('izin.show', $permit) }}" class="text-teal-800 hover:underline">{{ $permit->nomor_pengajuan }}</a></td>
                <td>{{ $permit->event->nama_event }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $permit->tanggal_pengajuan->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                <td>{{ $permit->versi_pengajuan }}</td>
                <td><x-permit-status :status="$permit->status_izin" /></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-stone-600">Belum ada pengajuan izin.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$permits" />
</x-layouts.dashboard>
