<x-layouts.dashboard title="Kategori Event">
    <x-primary-button :href="route('staf_dinas.kategori.create')">Tambah kategori</x-primary-button>

    <x-data-table :headers="['Nama kategori', 'Deskripsi', 'Dipakai event', 'Status', 'Aksi']">
        @forelse ($items as $kategori)
            <tr>
                <td class="font-medium">{{ $kategori->nama_kategori }}</td>
                <td class="min-w-56">{{ $kategori->deskripsi ?? '-' }}</td>
                <td>{{ $kategori->events_count }}</td>
                <td><x-status-badge :active="$kategori->status_aktif">{{ $kategori->status_aktif ? 'Aktif' : 'Nonaktif' }}</x-status-badge></td>
                <td><x-master-actions :item="$kategori" resource="kategori" :name="$kategori->nama_kategori" :active="$kategori->status_aktif" /></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-stone-600">Belum ada kategori.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$items" />
</x-layouts.dashboard>
