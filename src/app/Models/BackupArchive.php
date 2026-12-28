<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Berkas arsip di folder backup; bukan tabel database.
 */
class BackupArchive
{
    public const NAME_PATTERN = 'agravent-backup-[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{6}\.zip';

    public const DUMP_ENTRY = 'database.dump';

    public const MANIFEST_ENTRY = 'manifest.json';

    private const NAME_FORMAT = '\a\g\r\a\v\e\n\t-\b\a\c\k\u\p-Y-m-d_His\.\z\i\p';

    private function __construct(public readonly string $name) {}

    public static function directory(): string
    {
        return rtrim(config('backup.path'), '/');
    }

    public static function newPath(): string
    {
        return self::directory().'/'.now('Asia/Jakarta')->format(self::NAME_FORMAT);
    }

    /**
     * Arsip dari yang terbaru; nama berkas memuat waktu sehingga dapat diurutkan.
     *
     * @return Collection<int, self>
     */
    public static function all(): Collection
    {
        return collect(glob(self::directory().'/agravent-backup-*.zip') ?: [])
            ->map(basename(...))
            ->filter(self::isValidName(...))
            ->sortDesc()
            ->map(fn (string $name): self => new self($name))
            ->values();
    }

    /**
     * Nama yang tidak sesuai pola ditolak agar tidak bisa menunjuk berkas lain.
     */
    public static function find(string $name): ?self
    {
        return self::isValidName($name) && is_file(self::directory()."/{$name}") ? new self($name) : null;
    }

    public static function prune(): int
    {
        $expired = self::all()->slice(config('backup.keep'));
        $expired->each(fn (self $archive): bool => unlink($archive->path()));

        return $expired->count();
    }

    public function path(): string
    {
        return self::directory()."/{$this->name}";
    }

    public function size(): int
    {
        return (int) filesize($this->path());
    }

    public function createdAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(self::NAME_FORMAT, $this->name, 'Asia/Jakarta');
    }

    public function open(): ZipArchive
    {
        $zip = new ZipArchive;

        if ($zip->open($this->path(), ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("Arsip {$this->name} rusak atau tidak dapat dibaca.");
        }

        return $zip;
    }

    private static function isValidName(string $name): bool
    {
        return preg_match('/\A'.self::NAME_PATTERN.'\z/', $name) === 1;
    }
}
