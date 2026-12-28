<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\DatabaseGuard;

class DatabaseGuardTest extends TestCase
{
    private const SAFE = ['host' => DatabaseGuard::HOST, 'database' => DatabaseGuard::DATABASE, 'url' => ''];

    public function test_local_test_database_is_accepted(): void
    {
        $this->assertNull(DatabaseGuard::refusalReason(['default' => 'pgsql', 'connections' => ['pgsql' => self::SAFE]]));
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('unsafeConfigs')]
    public function test_any_other_database_stops_the_tests(array $changes, string $default = 'pgsql'): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('TES DIHENTIKAN');

        DatabaseGuard::ensureSafe(['default' => $default, 'connections' => ['pgsql' => [...self::SAFE, ...$changes]]]);
    }

    /**
     * @return array<string, array{0: array<string, string>, 1?: string}>
     */
    public static function unsafeConfigs(): array
    {
        return [
            'host supabase' => [['host' => 'aws-0-ap.pooler.SUPABASE.com']],
            'url supabase' => [['url' => 'postgres://user@db.supabase.co/postgres']],
            'url lain' => [['url' => 'postgres://lain/db']],
            'host lain' => [['host' => '10.0.0.5']],
            'database lain' => [['database' => 'agravent_uji']],
            'koneksi lain' => [[], 'sqlite'],
        ];
    }
}
