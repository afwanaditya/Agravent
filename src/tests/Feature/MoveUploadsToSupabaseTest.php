<?php

namespace Tests\Feature;

use App\Models\PermitDocument;
use Illuminate\Support\Facades\Storage;
use Tests\AuthTestCase;

class MoveUploadsToSupabaseTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        array_map(Storage::fake(...), ['local', 'public', 'supabase_private', 'supabase_public']);
    }

    public function test_files_keep_their_path_and_local_copies_remain(): void
    {
        Storage::disk('local')->put('dokumen-izin/a.pdf', 'izin');
        Storage::disk('public')->put('poster/b.webp', 'poster');
        Storage::disk('public')->put('.gitignore', '*');

        $this->artisan('berkas:pindah-ke-supabase')->assertSuccessful();
        $this->artisan('berkas:pindah-ke-supabase')->expectsOutputToContain('sudah ada, dilewati')->assertSuccessful();

        $this->assertSame(['dokumen-izin/a.pdf'], Storage::disk('supabase_private')->allFiles());
        $this->assertSame(['poster/b.webp'], Storage::disk('supabase_public')->allFiles());
        $this->assertSame('izin', Storage::disk('supabase_private')->get('dokumen-izin/a.pdf'));
        Storage::disk('local')->assertExists('dokumen-izin/a.pdf');
    }

    public function test_different_file_in_bucket_is_not_overwritten(): void
    {
        Storage::disk('local')->put('panduan/a.pdf', 'lama');
        Storage::disk('supabase_private')->put('panduan/a.pdf', 'baru');

        $this->artisan('berkas:pindah-ke-supabase')->assertFailed();
        $this->assertSame('baru', Storage::disk('supabase_private')->get('panduan/a.pdf'));
    }

    public function test_file_recorded_in_database_but_missing_is_reported(): void
    {
        $document = PermitDocument::factory()->create();

        $this->artisan('berkas:pindah-ke-supabase')
            ->expectsOutputToContain("supabase_private/{$document->path_file}")->assertFailed();
    }
}
