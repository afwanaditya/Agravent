<x-layouts.dashboard title="Kelola Panduan">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-stone-600">Panduan PDF untuk tiap peran dan untuk pengunjung portal.</p>
        <x-primary-button :href="route('admin.panduan.create')">Tambah panduan</x-primary-button>
    </div>

    <x-data-table :headers="['Judul', 'Peran sasaran', 'Versi', 'Diperbarui', 'Aksi']">
        @forelse ($guides as $guide)
            <tr>
                <td class="min-w-48 font-medium wrap-break-word">{{ $guide->judul_panduan }}</td>
                <td class="whitespace-nowrap">{{ $guide->audienceLabel() }}</td>
                <td>{{ $guide->versi }}</td>
                <td class="whitespace-nowrap">{{ $guide->updated_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB<span class="block text-stone-600">{{ $guide->editor->nama_lengkap }}</span></td>
                <td>
                    <div class="flex gap-3 font-medium whitespace-nowrap">
                        @can('view', $guide)
                            <a href="{{ route('panduan.show', $guide) }}" class="text-teal-800 hover:underline">Baca<span class="sr-only"> {{ $guide->judul_panduan }}</span></a>
                        @endcan
                        <a href="{{ route('admin.panduan.edit', $guide) }}" class="text-teal-800 hover:underline">Edit<span class="sr-only"> {{ $guide->judul_panduan }}</span></a>
                        <form method="POST" action="{{ route('admin.panduan.destroy', $guide) }}" data-confirm="Hapus {{ $guide->judul_panduan }} beserta berkasnya secara permanen?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-700 hover:underline">Hapus<span class="sr-only"> {{ $guide->judul_panduan }}</span></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-stone-600">Belum ada panduan.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$guides" />
</x-layouts.dashboard>
