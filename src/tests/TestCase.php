<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pemeriksaan ini berjalan sebelum RefreshDatabase menyentuh database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        DatabaseGuard::ensureSafe($app['config']->get('database'));

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('supabase_public');
        Storage::fake('supabase_private');
    }
}
