<?php

namespace App\Console\Commands;

use App\Models\EventPromotion;
use App\Models\PermitDocument;
use App\Models\UserGuide;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('berkas:pindah-ke-supabase')]
#[Description('Menyalin berkas unggahan dari disk lokal ke Supabase Storage dengan path yang sama; berkas lokal tidak dihapus')]
class MoveUploadsToSupabase extends Command
{
    /**
     * Disk lokal lama => bucket tujuan.
     */
    private const DESTINATIONS = [
        'local' => 'supabase_private',
        'public' => 'supabase_public',
    ];

    /**
     * Aman dijalankan berulang: berkas yang sudah ada dan sama dilewati, yang
     * isinya berbeda dilaporkan tanpa ditimpa.
     */
    public function handle(): int
    {
        $failed = 0;

        foreach (self::DESTINATIONS as $source => $destination) {
            foreach (Storage::disk($source)->allFiles() as $path) {
                if (basename($path) === '.gitignore') {
                    continue;
                }

                try {
                    $result = $this->copyFile($source, $destination, $path);
                } catch (Throwable $exception) {
                    report($exception);
                    $result = 'GAGAL: '.$exception->getMessage();
                }

                $failed += (int) str_starts_with($result, 'GAGAL');
                $this->line("{$destination}/{$path}: {$result}");
            }
        }

        $missing = $this->missingFiles();
        $this->newLine();
        array_map(fn (string $path) => $this->error("Tercatat di database tetapi tidak ada di bucket: {$path}"), $missing);

        if ($failed > 0 || $missing !== []) {
            $this->error("Selesai dengan masalah: {$failed} berkas gagal, ".count($missing).' berkas tidak ditemukan.');

            return self::FAILURE;
        }

        $this->info('Semua berkas yang tercatat di database sudah ada di Supabase Storage.');

        return self::SUCCESS;
    }

    /**
     * Isi di bucket dibaca ulang agar salinannya dipastikan utuh.
     */
    private function copyFile(string $source, string $destination, string $path): string
    {
        $contents = Storage::disk($source)->get($path);
        $target = Storage::disk($destination);

        if ($target->exists($path)) {
            return $target->get($path) === $contents
                ? 'sudah ada, dilewati'
                : 'GAGAL: sudah ada dengan isi berbeda, tidak ditimpa';
        }

        $target->put($path, $contents);

        return $target->get($path) === $contents
            ? 'disalin dan terverifikasi ('.strlen($contents).' byte)'
            : 'GAGAL: isi di bucket berbeda dari aslinya';
    }

    /**
     * @return array<int, string>
     */
    private function missingFiles(): array
    {
        $recorded = [
            'supabase_private' => PermitDocument::pluck('path_file')->merge(UserGuide::pluck('konten_file')),
            'supabase_public' => EventPromotion::whereNotNull('poster_path')->pluck('poster_path'),
        ];
        $missing = [];

        foreach ($recorded as $disk => $paths) {
            array_push($missing, ...$paths->diff(Storage::disk($disk)->allFiles())->map(fn (string $path): string => "{$disk}/{$path}"));
        }

        return $missing;
    }
}
