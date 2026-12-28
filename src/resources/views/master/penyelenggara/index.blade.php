<x-layouts.dashboard title="Penyelenggara">
    <x-primary-button :href="route('staf_dinas.penyelenggara.create')">Tambah penyelenggara</x-primary-button>

    <x-data-table :headers="['Nama organisasi', 'Jenis', 'PIC', 'Akun pemilik', 'Dipakai event', 'Status', 'Aksi']">
        @forelse ($items as $penyelenggara)
            <tr>
                <td class="font-medium">{{ $penyelenggara->nama_organisasi }}</td>
                <td>{{ $penyelenggara->jenis_penyelenggara }}</td>
                <td>{{ $penyelenggara->nama_pic }}<br><span class="text-stone-600">{{ $penyelenggara->kontak_pic }}</span></td>
                <td>{{ $penyelenggara->user->email }}</td>
                <td>{{ $penyelenggara->events_count }}</td>
                <td><x-status-badge :active="$penyelenggara->isActive()">{{ \App\Models\Organizer::STATUS_LABELS[$penyelenggara->status_verifikasi] ?? $penyelenggara->status_verifikasi }}</x-status-badge></td>
                <td><x-master-actions :item="$penyelenggara" resource="penyelenggara" :name="$penyelenggara->nama_organisasi" :active="$penyelenggara->isActive()" /></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-stone-600">Belum ada penyelenggara.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$items" />
</x-layouts.dashboard>
