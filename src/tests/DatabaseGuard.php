<?php

namespace Tests;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mencegah tes menyentuh database selain database uji lokal, karena
 * RefreshDatabase menghapus semua tabel di database yang sedang dipakai.
 */
class DatabaseGuard
{
    public const HOST = 'db-uji';

    public const DATABASE = 'agravent_test';

    /**
     * Target simulasi restore selama tes, terpisah dari agravent_uji.
     */
    public const RESTORE_DATABASE = 'agravent_test_restore';

    /**
     * @param  array<string, mixed>  $config  Isi config('database') yang benar-benar dipakai aplikasi
     */
    public static function ensureSafe(array $config): void
    {
        $reason = self::refusalReason($config);

        if ($reason !== null) {
            throw new RuntimeException(
                "TES DIHENTIKAN: {$reason}. Tes hanya boleh memakai database ".self::DATABASE.' di '.self::HOST
                .'. Periksa phpunit.xml, lalu jalankan "php artisan config:clear".'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function refusalReason(array $config): ?string
    {
        foreach ($config['connections'] as $name => $connection) {
            if (Str::contains(json_encode([$connection['host'] ?? null, $connection['url'] ?? null]), 'supabase', ignoreCase: true)) {
                return "koneksi \"{$name}\" mengarah ke Supabase";
            }
        }

        $default = $config['connections'][$config['default']] ?? [];

        return match (true) {
            $config['default'] !== 'pgsql' => "koneksi default adalah \"{$config['default']}\", bukan \"pgsql\"",
            filled($default['url'] ?? null) => 'DB_URL terisi',
            ($default['host'] ?? null) !== self::HOST => 'DB_HOST bukan '.self::HOST,
            ($default['database'] ?? null) !== self::DATABASE => 'DB_DATABASE bukan '.self::DATABASE,
            default => null,
        };
    }
}
