<x-layouts.dashboard title="Lokasi">
    <x-primary-button :href="route('staf_dinas.lokasi.create')">Tambah lokasi</x-primary-button>

    <x-data-table :headers="['Nama lokasi', 'Alamat', 'Kecamatan', 'Kapasitas', 'Dipakai event', 'Status', 'Aksi']">
        @forelse ($items as $lokasi)
            <tr>
                <td class="font-medium">{{ $lokasi->nama_lokasi }}</td>
                <td class="min-w-48">{{ $lokasi->alamat }}</td>
                <td>{{ $lokasi->kecamatan }}</td>
                <td class="tabular-nums">{{ $lokasi->kapasitas === null ? '-' : number_format($lokasi->kapasitas, 0, ',', '.') }}</td>
                <td>{{ $lokasi->events_count }}</td>
                <td><x-status-badge :active="$lokasi->status_aktif">{{ $lokasi->status_aktif ? 'Aktif' : 'Nonaktif' }}</x-status-badge></td>
                <td><x-master-actions :item="$lokasi" resource="lokasi" :name="$lokasi->nama_lokasi" :active="$lokasi->status_aktif" /></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-stone-600">Belum ada lokasi.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$items" />
</x-layouts.dashboard>
