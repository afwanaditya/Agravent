<x-layouts.dashboard title="Detail Log Audit">
    <div class="max-w-5xl">
        <h2 class="text-xl font-semibold">{{ \App\Models\AuditLog::actionLabel($log->aksi) }}</h2>
        <dl class="mt-4 grid gap-x-8 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-4 [&_dd]:mt-0.5 [&_dd]:font-medium [&_dt]:text-stone-600">
            <div><dt>Waktu</dt><dd>{{ $log->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
            <div><dt>Pelaku</dt><dd>{{ $log->user->nama_lengkap }} ({{ $log->user->role->label() }})</dd></div>
            <div><dt>Data</dt><dd>{{ $log->nama_tabel }}, ID {{ $log->record_id }}</dd></div>
            <div><dt>Alamat IP</dt><dd>{{ $log->ip_address }}</dd></div>
        </dl>

        @if ($changes === [])
            <p class="mt-8 text-stone-700">{{ in_array($log->aksi, ['reset_password', 'ubah_password'], true) ? 'Kata sandi diganti. Isinya tidak pernah dicatat di log.' : 'Log ini tidak memuat rincian data.' }}</p>
        @else
            <div class="mt-6 overflow-x-auto rounded-md border border-stone-200 bg-white">
                <table class="w-full min-w-2xl table-fixed text-left text-sm">
                    <thead class="border-b border-stone-200 text-stone-600">
                        <tr>
                            <th scope="col" class="w-1/4 px-3 py-3 font-medium">Kolom</th>
                            <th scope="col" class="px-3 py-3 font-medium">Sebelum</th>
                            <th scope="col" class="px-3 py-3 font-medium">Sesudah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 [&_td]:px-3 [&_td]:py-3 [&_td]:align-top [&_td]:wrap-break-word [&_td]:whitespace-pre-line [&_th]:px-3 [&_th]:py-3 [&_th]:align-top">
                        @foreach ($changes as $change)
                            <tr @class(['bg-amber-50' => $change['changed']])>
                                <th scope="row" class="font-medium">{{ Str::ucfirst(str_replace('_', ' ', $change['field'])) }}@if ($change['changed'])<span class="ml-2 rounded bg-amber-200 px-1.5 py-0.5 text-xs text-amber-950">Berubah</span>@endif</th>
                                <td>{{ $log->data_sebelum === null ? '-' : \App\Models\AuditLog::formatValue($change['before'], $names[$change['field']] ?? []) }}</td>
                                <td @class(['font-semibold' => $change['changed']])>{{ $log->data_sesudah === null ? '-' : \App\Models\AuditLog::formatValue($change['after'], $names[$change['field']] ?? []) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <a href="{{ route('admin.log.index', request()->query()) }}" class="mt-8 inline-block text-sm font-medium text-teal-800 hover:underline">Kembali ke log audit</a>
    </div>
</x-layouts.dashboard>
