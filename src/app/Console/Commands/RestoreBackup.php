<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsBackupOperations;
use App\Models\BackupArchive;
use App\Models\BackupLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

#[Signature('backup:restore-uji {arsip? : Nama arsip; bawaannya arsip terbaru} {--admin= : ID admin pelaksana}')]
#[Description('Simulasi restore arsip backup ke database uji lokal (db-uji), tidak pernah ke database utama')]
class RestoreBackup extends Command
{
    use RunsBackupOperations;

    public const BUSY = 3;

    public const TARGET_CONNECTION = 'db_uji';

    /**
     * Satu-satunya host yang boleh menerima restore. Sengaja tidak dapat diatur lewat konfigurasi.
     */
    private const ALLOWED_HOST = 'db-uji';

    public function handle(): int
    {
        $name = $this->argument('arsip') ?? BackupArchive::all()->first()?->name;
        $archive = $name === null ? null : BackupArchive::find($name);

        if ($archive === null) {
            $this->error('Arsip backup tidak ditemukan.');

            return self::FAILURE;
        }

        return $this->runLogged([
            'jenis_operasi' => BackupLog::OPERATION_RESTORE,
            'tipe_backup' => BackupLog::TYPE_MANUAL,
            'lokasi_penyimpanan' => $archive->path(),
            'ukuran_byte' => $archive->size(),
        ], fn (string $workspace): array => $this->restore($workspace, $archive));
    }

    /**
     * @return array<string, mixed>
     */
    private function restore(string $workspace, BackupArchive $archive): array
    {
        $reason = self::refusalReason();

        if ($reason !== null) {
            throw new RuntimeException("Restore ditolak: {$reason}. Restore hanya boleh ke database uji lokal.");
        }

        $startedAt = microtime(true);

        $zip = $archive->open();
        $manifest = $this->extractDump($zip, $workspace);
        $this->verifyFiles($zip, $manifest['jumlah_berkas']);
        $zip->close();

        $target = DB::connection(self::TARGET_CONNECTION);
        $target->statement('DROP SCHEMA IF EXISTS public CASCADE');
        $target->statement('CREATE SCHEMA public');
        $this->runPostgres([
            'pg_restore', '--no-owner', '--no-privileges', '--exit-on-error', '--single-transaction',
            "--use-list={$this->restoreList($workspace)}", "--dbname={$target->getConfig('database')}",
            "{$workspace}/".BackupArchive::DUMP_ENTRY,
        ], $target->getConfig());

        $restored = [];

        foreach (array_keys($manifest['jumlah_baris']) as $table) {
            $restored[$table] = $target->table($table)->count();
        }

        return $this->verification($manifest, $restored, microtime(true) - $startedAt);
    }

    /**
     * Alasan target restore ditolak, atau null jika aman. Restore menghapus
     * seluruh isi target, jadi semua syarat harus terpenuhi.
     */
    public static function refusalReason(): ?string
    {
        $default = config('database.default');
        $target = config('database.connections.'.self::TARGET_CONNECTION);
        $host = Str::lower((string) ($target['host'] ?? ''));

        return match (true) {
            $default === self::TARGET_CONNECTION => 'target adalah koneksi default aplikasi',
            Str::contains($host, 'supabase') => 'target menunjuk ke host Supabase',
            $host === Str::lower((string) config("database.connections.{$default}.host")) => 'target menunjuk ke host database utama',
            $host !== self::ALLOWED_HOST || filled($target['url'] ?? null) => 'target bukan container '.self::ALLOWED_HOST,
            default => null,
        };
    }

    /**
     * @return array{jumlah_berkas: int, jumlah_baris: array<string, int>}
     */
    private function extractDump(ZipArchive $zip, string $workspace): array
    {
        $manifest = json_decode((string) $zip->getFromName(BackupArchive::MANIFEST_ENTRY), true);
        $dumpPath = "{$workspace}/".BackupArchive::DUMP_ENTRY;

        if (! isset($manifest['jumlah_baris'], $manifest['jumlah_berkas'], $manifest['sha256_dump'])
            || ! $zip->extractTo($workspace, BackupArchive::DUMP_ENTRY)
            || ! hash_equals($manifest['sha256_dump'], hash_file('sha256', $dumpPath))) {
            throw new RuntimeException('Isi arsip tidak lengkap atau rusak.');
        }

        return $manifest;
    }

    /**
     * Berkas unggahan dibaca penuh (ZipArchive memeriksa CRC-nya) tanpa
     * diekstrak, sehingga berkas asli tidak pernah tertimpa.
     */
    private function verifyFiles(ZipArchive $zip, int $expectedCount): void
    {
        $count = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            if (Str::startsWith($zip->getNameIndex($index), 'berkas/')) {
                $size = $zip->statIndex($index)['size'];
                $contents = $zip->getFromIndex($index);
                $count += (int) ($contents !== false && strlen($contents) === $size);
            }
        }

        if ($count !== $expectedCount) {
            throw new RuntimeException("Berkas unggahan dalam arsip tidak utuh: {$count} dari {$expectedCount} dapat dibaca.");
        }
    }

    /**
     * Daftar isi dump tanpa perintah pembuatan skema public, karena skemanya sudah dibuat.
     */
    private function restoreList(string $workspace): string
    {
        $listPath = "{$workspace}/daftar.txt";
        $this->runPostgres(['pg_restore', '--list', "--file={$listPath}", "{$workspace}/".BackupArchive::DUMP_ENTRY], config('database.connections.'.self::TARGET_CONNECTION));

        $lines = preg_grep('/^\d+; \d+ \d+ (SCHEMA - public|COMMENT - SCHEMA public) /', file($listPath), PREG_GREP_INVERT);
        file_put_contents($listPath, implode('', $lines));

        return $listPath;
    }

    /**
     * @param  array{jumlah_berkas: int, jumlah_baris: array<string, int>}  $manifest
     * @param  array<string, int>  $restored
     * @return array<string, mixed>
     */
    private function verification(array $manifest, array $restored, float $seconds): array
    {
        $expected = $manifest['jumlah_baris'];
        $different = array_keys(array_diff_assoc($expected, $restored));
        $shown = array_unique([...array_intersect(config('backup.main_tables'), array_keys($expected)), ...$different]);
        $details = array_map(fn (string $table): string => "{$table} {$restored[$table]}/{$expected[$table]}", $shown);
        $duration = number_format($seconds, 1, ',', '.').' detik';

        return [
            'status_operasi' => $different === [] ? BackupLog::STATUS_SUCCESS : BackupLog::STATUS_FAILED,
            'catatan' => implode("\n", [
                $different === []
                    ? 'Jumlah baris semua '.count($expected).' tabel cocok dengan saat backup.'
                    : 'Jumlah baris berbeda di tabel: '.implode(', ', $different).'.',
                'Baris di db-uji/saat backup: '.implode(', ', $details).'.',
                "{$manifest['jumlah_berkas']} berkas unggahan utuh. Lama restore: {$duration} (target maksimal 4 jam).",
            ]),
        ];
    }
}
