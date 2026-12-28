<x-layouts.dashboard title="Log Audit">
    <form method="GET" action="{{ route('admin.log.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-form-input name="dari" label="Dari tanggal" type="date" :value="$filters['dari'] ?? null" :required="false" />
        <x-form-input name="sampai" label="Sampai tanggal" type="date" :value="$filters['sampai'] ?? null" :required="false" />
        <x-form-select name="pelaku" label="Pelaku" :options="$userOptions" :selected="$filters['pelaku'] ?? null" placeholder="Semua pelaku" :required="false" />
        <x-form-select name="aksi" label="Aksi" :options="$actionOptions" :selected="$filters['aksi'] ?? null" placeholder="Semua aksi" :required="false" />
        <x-form-select name="tabel" label="Tabel" :options="$tableOptions" :selected="$filters['tabel'] ?? null" placeholder="Semua tabel" :required="false" />
        <div class="flex items-center gap-4 sm:col-span-2 lg:col-span-5">
            <x-primary-button>Terapkan</x-primary-button>
            @if ($filters)
                <a href="{{ route('admin.log.index') }}" class="text-sm font-medium text-teal-800 hover:underline">Hapus filter</a>
            @endif
            <p class="text-sm text-stone-600">{{ number_format($logs->total(), 0, ',', '.') }} log</p>
        </div>
    </form>

    <x-data-table :headers="['Waktu (WIB)', 'Pelaku', 'Aksi', 'Tabel', 'ID data', 'Alamat IP', 'Detail']">
        @forelse ($logs as $log)
            <tr>
                <td class="whitespace-nowrap tabular-nums">{{ $log->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                <td class="min-w-40"><span class="font-medium">{{ $log->user->nama_lengkap }}</span><span class="block text-stone-600">{{ $log->user->role->label() }}</span></td>
                <td class="whitespace-nowrap">{{ \App\Models\AuditLog::actionLabel($log->aksi) }}</td>
                <td>{{ $log->nama_tabel }}</td>
                <td class="tabular-nums">{{ $log->record_id }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ $log->ip_address }}</td>
                <td><a href="{{ route('admin.log.show', [...$filters, 'page' => $logs->currentPage(), 'log' => $log]) }}" class="font-medium text-teal-800 hover:underline">Lihat<span class="sr-only"> log {{ $log->id_log }}</span></a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-stone-600">{{ $filters ? 'Tidak ada log yang cocok dengan filter ini.' : 'Belum ada log audit.' }}</td></tr>
        @endforelse
    </x-data-table>

    <x-pagination :paginator="$logs" />
</x-layouts.dashboard>
