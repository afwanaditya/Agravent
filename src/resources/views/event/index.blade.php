<x-layouts.dashboard :title="auth()->user()->hasRole('staf_dinas') ? 'Kelola Event' : 'Event Saya'">
    <x-primary-button :href="route('event.create')">Tambah draf event</x-primary-button>

    <x-data-table :headers="['Nama event', 'Penyelenggara', 'Kategori', 'Lokasi', 'Tanggal', 'Status', 'Aksi']">
        @forelse ($events as $event)
            <tr>
                <td class="min-w-48 font-medium"><a href="{{ route('event.show', $event) }}" class="text-teal-800 hover:underline">{{ $event->nama_event }}</a></td>
                <td>{{ $event->organizer->nama_organisasi }}</td>
                <td>{{ $event->category->nama_kategori }}</td>
                <td>{{ $event->location->nama_lokasi }}</td>
                <td class="whitespace-nowrap tabular-nums">
                    {{ $event->tanggal_mulai->format('d/m/Y') }}@unless ($event->tanggal_mulai->equalTo($event->tanggal_selesai))
                        <br>s.d. {{ $event->tanggal_selesai->format('d/m/Y') }}
                    @endunless
                </td>
                <td><x-status-badge :active="$event->status_event === 'terpublikasi'">{{ \App\Models\Event::STATUS_LABELS[$event->status_event] }}</x-status-badge></td>
                <td>
                    @can('update', $event)
                        <a href="{{ route('event.edit', $event) }}" class="font-medium text-teal-800 hover:underline">Edit<span class="sr-only"> {{ $event->nama_event }}</span></a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-stone-600">Belum ada event.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$events" />
</x-layouts.dashboard>
