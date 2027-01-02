<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\AuthTestCase;

class DatabaseHealthTest extends AuthTestCase
{
    public function test_returns_ok_without_starting_a_session_when_database_is_reachable(): void
    {
        $response = $this->get('/health/db')->assertOk()->assertContent('OK');

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_returns_503_without_detail_when_database_is_unreachable(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new PDOException('could not translate host name "db-rahasia"'));

        $this->get('/health/db')->assertServiceUnavailable()->assertContent('GAGAL');
    }
}
