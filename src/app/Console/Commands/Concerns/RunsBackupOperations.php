<?php

namespace App\Console\Commands\Concerns;

use App\Models\BackupArchive;
use App\Models\BackupLog;
use App\Models\User;
use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

trait RunsBackupOperations
{
    /**
     * Admin yang dicatat sebagai pelaksana; tanpa opsi --admin dipakai admin pertama.
     */
    private function executor(): User
    {
        $admins = User::whereRelation('role', 'nama_role', 'admin')->orderBy('id_user');
        $id = $this->option('admin');

        return ($id === null ? $admins : $admins->whereKey((int) $id))->first()
            ?? throw new RuntimeException('Akun admin pelaksana tidak ditemukan.');
    }

    /**
     * Menjalankan operasi di folder sementara dan mencatat hasilnya. Kunci
     * berkas dipakai bersama oleh container app dan scheduler.
     *
     * @param  array<string, mixed>  $log
     * @param  Closure(string): array<string, mixed>  $operation  Menerima folder sementara, mengembalikan kolom log
     */
    private function runLogged(array $log, Closure $operation): int
    {
        $directory = BackupArchive::directory();
        $log['executed_by'] = $this->executor()->id_user;
        $lock = null;
        $workspace = null;

        try {
            if (! is_dir($directory) || ! is_writable($directory)) {
                throw new RuntimeException("Folder backup {$directory} tidak ada atau tidak dapat ditulis.");
            }

            $lock = fopen("{$directory}/.kunci", 'c');

            if ($lock === false || ! flock($lock, LOCK_EX | LOCK_NB)) {
                $this->error('Operasi backup atau restore lain sedang berjalan.');

                return self::BUSY;
            }

            (new Filesystem)->deleteDirectory("{$directory}/.kerja");
            $workspace = "{$directory}/.kerja";
            mkdir($workspace, 0700);

            $result = BackupLog::create([...$log, 'status_operasi' => BackupLog::STATUS_SUCCESS, ...$operation($workspace)]);
        } catch (Throwable $exception) {
            report($exception);
            $result = BackupLog::create([
                ...$log,
                'status_operasi' => BackupLog::STATUS_FAILED,
                'catatan' => mb_strimwidth($this->withoutPasswords($exception->getMessage()), 0, 2000, '…'),
            ]);
        } finally {
            if ($workspace !== null) {
                (new Filesystem)->deleteDirectory($workspace);
            }

            if (is_resource($lock)) {
                fclose($lock);
            }
        }

        $result->isSuccessful() ? $this->info($result->catatan) : $this->error($result->catatan);

        return $result->isSuccessful() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Password dikirim lewat environment agar tidak terlihat di daftar proses.
     *
     * @param  array<int, string>  $command
     * @param  array<string, mixed>  $connection
     */
    private function runPostgres(array $command, array $connection): void
    {
        $result = Process::timeout(config('backup.timeout'))
            ->env([
                'PGHOST' => $connection['host'],
                'PGPORT' => (string) $connection['port'],
                'PGDATABASE' => $connection['database'],
                'PGUSER' => $connection['username'],
                'PGPASSWORD' => $connection['password'],
                'PGSSLMODE' => $connection['sslmode'] ?? 'prefer',
            ])
            ->run($command);

        if ($result->failed()) {
            throw new RuntimeException("{$command[0]} gagal: ".trim($result->errorOutput()));
        }
    }

    private function withoutPasswords(string $message): string
    {
        $passwords = array_filter(array_column(config('database.connections'), 'password'));

        return str_replace($passwords, '***', $message);
    }
}
