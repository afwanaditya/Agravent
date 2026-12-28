<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsBackupOperations;
use App\Models\BackupArchive;
use App\Models\BackupLog;
use App\Models\EventPromotion;
use App\Models\PermitDocument;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

#[Signature('backup:buat {--otomatis : Dijalankan oleh jadwal} {--jika-perlu : Lewati jika arsip terbaru masih cukup baru} {--admin= : ID admin pelaksana}')]
#[Description('Membuat arsip backup berisi dump database dan berkas unggahan')]
class CreateBackup extends Command
{
    use RunsBackupOperations;

    public const BUSY = 3;

    /**
     * Bucket Supabase berisi unggahan; semua isinya masuk ke arsip.
     */
    private const DISKS = [PermitDocument::DISK, EventPromotion::POSTER_DISK];

    public function handle(): int
    {
        $latest = BackupArchive::all()->first();

        if ($this->option('jika-perlu') && $latest !== null && $latest->createdAt()->diffInMinutes(now()) < config('backup.max_age_minutes')) {
            $this->info('Arsip terbaru masih cukup baru, backup dilewati.');

            return self::SUCCESS;
        }

        $path = BackupArchive::newPath();

        return $this->runLogged([
            'jenis_operasi' => BackupLog::OPERATION_BACKUP,
            'tipe_backup' => $this->option('otomatis') ? BackupLog::TYPE_AUTOMATIC : BackupLog::TYPE_MANUAL,
            'lokasi_penyimpanan' => $path,
        ], fn (string $workspace): array => $this->create($workspace, $path));
    }

    /**
     * @return array<string, mixed>
     */
    private function create(string $workspace, string $path): array
    {
        $dumpPath = "{$workspace}/".BackupArchive::DUMP_ENTRY;
        $rowCounts = $this->dumpDatabase($dumpPath);

        $zipPath = "{$workspace}/arsip.zip";
        $fileCount = $this->writeArchive($workspace, $zipPath, $dumpPath, $rowCounts);

        if (file_exists($path)) {
            throw new RuntimeException('Arsip dengan waktu yang sama sudah ada. Coba lagi.');
        }

        chmod($zipPath, 0600);
        rename($zipPath, $path);
        $prunedCount = BackupArchive::prune();

        return [
            'ukuran_byte' => filesize($path),
            'catatan' => count($rowCounts).' tabel ('.array_sum($rowCounts)." baris) dan {$fileCount} berkas unggahan dicadangkan."
                .($prunedCount > 0 ? " {$prunedCount} arsip lama dihapus." : ''),
        ];
    }

    /**
     * Jumlah baris dihitung dari snapshot yang sama dengan pg_dump, sehingga
     * perubahan data selama backup tidak membuat verifikasi keliru.
     *
     * @return array<string, int>
     */
    private function dumpDatabase(string $dumpPath): array
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Backup hanya mendukung database PostgreSQL.');
        }

        return $connection->transaction(function (Connection $connection) use ($dumpPath): array {
            $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
            $snapshot = $connection->selectOne('SELECT pg_export_snapshot() AS id')->id;

            $this->runPostgres([
                'pg_dump', '--format=custom', '--schema=public', '--no-owner', '--no-privileges',
                "--snapshot={$snapshot}", "--file={$dumpPath}",
            ], $connection->getConfig());

            return collect(Schema::getTableListing('public', schemaQualified: false))
                ->sort()
                ->mapWithKeys(fn (string $table): array => [$table => $connection->table($table)->count()])
                ->all();
        });
    }

    /**
     * @param  array<string, int>  $rowCounts
     */
    private function writeArchive(string $workspace, string $zipPath, string $dumpPath, array $rowCounts): int
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('Arsip tidak dapat dibuat.');
        }

        $zip->addFile($dumpPath, BackupArchive::DUMP_ENTRY);
        $fileCount = 0;

        foreach (self::DISKS as $diskName) {
            $disk = Storage::disk($diskName);

            foreach ($disk->allFiles() as $file) {
                // Penanda folder kosong buatan dashboard Supabase
                if (basename($file) === '.emptyFolderPlaceholder') {
                    continue;
                }

                $localPath = "{$workspace}/unggahan-{$fileCount}";

                if (file_put_contents($localPath, $disk->readStream($file)) !== $disk->size($file)) {
                    throw new RuntimeException("Berkas {$diskName}/{$file} gagal diunduh dengan lengkap.");
                }

                $zip->addFile($localPath, "berkas/{$diskName}/{$file}");
                $fileCount++;
            }
        }

        $zip->addFromString(BackupArchive::MANIFEST_ENTRY, json_encode([
            'dibuat_pada' => now('Asia/Jakarta')->toIso8601String(),
            'sha256_dump' => hash_file('sha256', $dumpPath),
            'jumlah_berkas' => $fileCount,
            'jumlah_baris' => $rowCounts,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        if (! $zip->close()) {
            throw new RuntimeException('Arsip gagal ditulis. Periksa sisa ruang penyimpanan.');
        }

        return $fileCount;
    }
}
