<?php

namespace Tests\Feature;

use Illuminate\Support\Env;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Pengaman host database hanya ada di entrypoint image SJK. Di Vercel, development,
 * dan tes, aplikasi harus menerima host apa pun.
 */
class DatabaseHostTest extends TestCase
{
    #[TestWith(['db-uji'])]
    #[TestWith(['uji.supabase.invalid'])]
    public function test_any_database_host_is_accepted_without_sjk_mode(string $host): void
    {
        config(['database.connections.pgsql.host' => $host]);

        $this->assertNull(Env::get('SJK_MODE'));
        $this->get('/up')->assertOk();
    }
}
