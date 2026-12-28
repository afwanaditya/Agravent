<x-layouts.dashboard title="Promosi Event">
    <p class="text-sm text-stone-600">Event yang sudah terpublikasi atau sudah memiliki materi promosi.</p>

    <x-data-table :headers="['Nama event', 'Tanggal', 'Status event', 'Status promosi', 'Diperbarui oleh', 'Aksi']">
        @forelse ($events as $event)
            <tr>
                <td class="min-w-48 font-medium"><a href="{{ route('event.show', $event) }}" class="text-teal-800 hover:underline">{{ $event->nama_event }}</a></td>
                <td class="whitespace-nowrap">{{ $event->dateRangeLabel() }}</td>
                <td><x-status-badge :active="$event->status_event === \App\Models\Event::STATUS_PUBLISHED">{{ \App\Models\Event::STATUS_LABELS[$event->status_event] }}</x-status-badge></td>
                <td>
                    @if ($event->promotion)
                        <x-status-badge :active="$event->promotion->isLive()">{{ \App\Models\EventPromotion::STATUS_LABELS[$event->promotion->status_publikasi] }}</x-status-badge>
                    @else
                        <span class="text-stone-600">Belum dibuat</span>
                    @endif
                </td>
                <td>{{ $event->promotion?->editor->nama_lengkap ?? '-' }}</td>
                <td class="whitespace-nowrap"><a href="{{ route('promosi.edit', $event) }}" class="font-medium text-teal-800 hover:underline">{{ $event->promotion ? 'Edit promosi' : 'Buat promosi' }}</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-stone-600">Belum ada event terpublikasi.</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$events" />
</x-layouts.dashboard>
