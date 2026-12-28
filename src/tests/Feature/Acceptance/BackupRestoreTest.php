<?php

namespace Tests\Feature\Acceptance;

use App\Models\BackupArchive;
use App\Models\BackupLog;
use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\DatabaseGuard;
use Tests\TestCase;

/**
 * Menjalankan pg_dump dan pg_restore sungguhan. Memakai DatabaseMigrations karena
 * pg_dump tidak dapat melihat data di dalam transaksi milik RefreshDatabase.
 */
class BackupRestoreTest extends TestCase
{
    use DatabaseMigrations;

    #[Group('KF-21')]
    #[TestDox('Backup manual berisi database dan berkas, lalu dapat dipulihkan ke database uji')]
    public function test_kf21_manual_backup_can_be_restored(): void
    {
        $directory = sys_get_temp_dir().'/uji-backup-'.bin2hex(random_bytes(6));
        mkdir($directory);
        $this->beforeApplicationDestroyed(function () use ($directory): void {
            DB::purge('db_uji');
            (new Filesystem)->deleteDirectory($directory);
        });
        config(['backup.path' => $directory]);
        $this->seed(RoleSeeder::class);
        $event = Event::factory()->create(['nama_event' => 'Event Dicadangkan']);
        Storage::disk('supabase_private')->put('dokumen-izin/a.pdf', 'isi dokumen');
        Storage::disk('supabase_public')->put('poster/b.webp', 'isi poster');
        $admin = User::factory()->create(['id_role' => Role::where('nama_role', 'admin')->value('id_role')]);

        $this->actingAs($admin)->post('/admin/backup')->assertSessionHas('status');
        $archive = BackupArchive::all()->sole();
        $zip = $archive->open();
        $this->assertSame('isi dokumen', $zip->getFromName('berkas/supabase_private/dokumen-izin/a.pdf'));
        $this->assertSame('isi poster', $zip->getFromName('berkas/supabase_public/poster/b.webp'));
        $zip->close();
        $event->update(['nama_event' => 'Diubah setelah backup']);

        // Di produksi host database utama berbeda dari db-uji; koneksi yang sudah terbuka tidak terpengaruh.
        config(['database.connections.pgsql.host' => 'db.utama']);
        $this->post("/admin/backup/{$archive->name}/simulasi-restore")->assertSessionHas('status');
        config(['database.connections.pgsql.host' => DatabaseGuard::HOST]);

        $this->assertSame(DatabaseGuard::RESTORE_DATABASE, DB::connection('db_uji')->getDatabaseName());
        $this->assertSame('Event Dicadangkan', DB::connection('db_uji')->table('events')->value('nama_event'));
        $this->assertSame('Diubah setelah backup', $event->fresh()->nama_event);
        $this->assertSame(
            [['backup', 'manual', 'berhasil'], ['restore', 'manual', 'berhasil']],
            BackupLog::orderBy('id_backup')->get()->map(fn (BackupLog $log): array => [$log->jenis_operasi, $log->tipe_backup, $log->status_operasi])->all(),
        );
    }
}
