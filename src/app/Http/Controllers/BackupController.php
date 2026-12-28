<?php

namespace App\Http\Controllers;

use App\Console\Commands\CreateBackup;
use App\Console\Commands\RestoreBackup;
use App\Models\BackupArchive;
use App\Models\BackupLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    private const UNAVAILABLE = 'Backup dan restore hanya tersedia di server utama.';

    public function index(): View
    {
        return view('admin.backup.index', [
            'enabled' => config('backup.enabled'),
            'archives' => config('backup.enabled') ? BackupArchive::all() : collect(),
            'logs' => BackupLog::with('executor')->orderByDesc('executed_at')->orderByDesc('id_backup')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->run($request, CreateBackup::class, [], 'Backup berhasil dibuat.', 'Backup gagal.');
    }

    public function restore(Request $request, string $arsip): RedirectResponse
    {
        abort_if(config('backup.enabled') && BackupArchive::find($arsip) === null, 404, 'Arsip backup tidak ditemukan.');

        return $this->run($request, RestoreBackup::class, ['arsip' => $arsip], 'Simulasi restore ke DB Uji berhasil.', 'Simulasi restore gagal.');
    }

    public function download(string $arsip): BinaryFileResponse
    {
        abort_unless(config('backup.enabled'), 404, self::UNAVAILABLE);

        $archive = BackupArchive::find($arsip) ?? abort(404, 'Arsip backup tidak ditemukan.');

        return response()->download($archive->path(), $archive->name, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Operasi tetap diselesaikan walau admin menutup halaman.
     *
     * @param  class-string  $command
     * @param  array<string, string>  $arguments
     */
    private function run(Request $request, string $command, array $arguments, string $success, string $failure): RedirectResponse
    {
        $redirect = redirect()->route('admin.backup.index');

        if (! config('backup.enabled')) {
            return $redirect->with('error', self::UNAVAILABLE);
        }

        ignore_user_abort(true);
        set_time_limit(config('backup.timeout'));

        $exitCode = Artisan::call($command, [...$arguments, '--admin' => $request->user()->id_user]);

        return match ($exitCode) {
            0 => $redirect->with('status', "{$success} Rinciannya ada di riwayat."),
            CreateBackup::BUSY => $redirect->with('error', 'Operasi backup atau restore lain sedang berjalan. Coba lagi beberapa saat lagi.'),
            default => $redirect->with('error', "{$failure} Penyebabnya ada di riwayat."),
        };
    }
}
