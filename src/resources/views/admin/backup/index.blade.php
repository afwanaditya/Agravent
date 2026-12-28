<x-layouts.dashboard title="Backup & Restore">
    @if ($enabled)
        <section aria-labelledby="arsip">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <h2 id="arsip" class="text-xl font-semibold">Arsip backup</h2>
                    <p class="mt-1 text-sm text-stone-600">Dibuat otomatis setiap hari pukul 01.00 WIB jika scheduler dinyalakan di komputer utama. Hanya {{ config('backup.keep') }} arsip terbaru yang disimpan. Arsip berisi data pribadi, jadi simpan hasil unduhan di tempat yang aman.</p>
                </div>
                <form method="POST" action="{{ route('admin.backup.store') }}" data-confirm="Buat backup sekarang? Jangan tutup halaman sampai selesai.">
                    @csrf
                    <x-primary-button>Backup Sekarang</x-primary-button>
                </form>
            </div>

            <x-data-table :headers="['Nama arsip', 'Ukuran', 'Waktu (WIB)', 'Aksi']">
                @forelse ($archives as $archive)
                    <tr>
                        <td class="font-medium whitespace-nowrap">{{ $archive->name }}</td>
                        <td class="whitespace-nowrap tabular-nums">{{ Number::fileSize($archive->size(), 1) }}</td>
                        <td class="whitespace-nowrap tabular-nums">{{ $archive->createdAt()->format('d/m/Y H:i:s') }}</td>
                        <td>
                            <div class="flex gap-4 font-medium whitespace-nowrap">
                                <a href="{{ route('admin.backup.download', $archive->name) }}" class="text-teal-800 hover:underline">Unduh<span class="sr-only"> {{ $archive->name }}</span></a>
                                <form method="POST" action="{{ route('admin.backup.restore', $archive->name) }}" data-confirm="Jalankan simulasi restore {{ $archive->name }}? Isi DB Uji akan dihapus dan diganti. Database utama tidak berubah.">
                                    @csrf
                                    <button type="submit" class="text-teal-800 hover:underline">Simulasi Restore ke DB Uji<span class="sr-only"> {{ $archive->name }}</span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-stone-600">Belum ada arsip backup.</td></tr>
                @endforelse
            </x-data-table>
        </section>
    @else
        <section aria-labelledby="arsip" class="max-w-2xl rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-amber-950">
            <h2 id="arsip" class="font-semibold">Backup dan restore hanya tersedia di server utama</h2>
            <p class="mt-1 text-sm">Server ini tidak dapat membuat, mengunduh, atau memulihkan arsip. Buka aplikasi di server utama untuk menjalankannya. Riwayat operasi tetap dapat dilihat di bawah.</p>
        </section>
    @endif

    <section aria-labelledby="riwayat" class="mt-10">
        <h2 id="riwayat" class="text-xl font-semibold">Riwayat operasi</h2>
        <x-data-table :headers="['Waktu (WIB)', 'Operasi', 'Tipe', 'Pelaksana', 'Status', 'Arsip', 'Ukuran', 'Catatan']">
            @forelse ($logs as $log)
                <tr class="align-top">
                    <td class="whitespace-nowrap tabular-nums">{{ $log->executed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                    <td class="whitespace-nowrap">{{ \App\Models\BackupLog::OPERATION_LABELS[$log->jenis_operasi] }}</td>
                    <td>{{ Str::ucfirst($log->tipe_backup) }}</td>
                    <td class="min-w-32">{{ $log->executor->nama_lengkap }}</td>
                    <td><span @class(['rounded px-2 py-0.5 text-xs font-medium', 'bg-teal-100 text-teal-900' => $log->isSuccessful(), 'bg-red-100 text-red-900' => ! $log->isSuccessful()])>{{ Str::ucfirst($log->status_operasi) }}</span></td>
                    <td class="min-w-56 break-all">{{ $log->lokasi_penyimpanan }}</td>
                    <td class="whitespace-nowrap tabular-nums">{{ $log->ukuran_byte === null ? '-' : Number::fileSize($log->ukuran_byte, 1) }}</td>
                    <td class="min-w-80 whitespace-pre-line wrap-break-word">{{ $log->catatan }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-stone-600">Belum ada operasi backup atau restore.</td></tr>
            @endforelse
        </x-data-table>
        <x-pagination :paginator="$logs" />
    </section>
</x-layouts.dashboard>
