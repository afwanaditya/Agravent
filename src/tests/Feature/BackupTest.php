<?php

namespace Tests\Feature;

use App\Console\Commands\CreateBackup;
use App\Console\Commands\RestoreBackup;
use App\Models\BackupArchive;
use App\Models\BackupLog;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

/**
 * pg_dump dan pg_restore dipalsukan di sini; yang sungguhan diuji di Acceptance\BackupRestoreTest.
 */
#[Group('KF-21')]
class BackupTest extends AuthTestCase
{
    private User $admin;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-27 03:00:00');
        $this->directory = sys_get_temp_dir().'/uji-backup-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
        config([
            'backup.path' => $this->directory,
            // Database tes dan target restore berada di server yang sama, berbeda dari produksi.
            'database.connections.pgsql.host' => 'db.utama',
        ]);
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($this->directory));
        Process::fake();
        $this->admin = $this->createUser('admin', ['nama_lengkap' => 'Admin Pertama']);
    }

    public function test_only_admin_can_access_backups(): void
    {
        $name = $this->archive('2026-12-27_010000');
        $this->get(route('admin.backup.index'))->assertRedirect(route('login'));

        foreach (['kepala_dinas', 'staf_dinas', 'penyelenggara', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role))->get(route('admin.backup.index'))->assertForbidden();
            $this->get(route('admin.backup.download', $name))->assertForbidden();
            $this->post(route('admin.backup.store'))->assertForbidden();
            $this->post(route('admin.backup.restore', $name))->assertForbidden();
        }

        $this->assertSame(0, BackupLog::count());
    }

    public function test_admin_sees_archives_newest_first_and_can_download(): void
    {
        $older = $this->archive('2026-12-25_010000');
        $newer = $this->archive('2026-12-26_010000');
        file_put_contents("{$this->directory}/rahasia.txt", 'x');

        $this->switchTo($this->admin)->get(route('admin.backup.index'))->assertOk()
            ->assertSeeInOrder([$newer, '26/12/2026 01:00:00', $older])->assertDontSee('rahasia.txt');
        $this->get(route('admin.backup.download', $newer))->assertOk()->assertDownload($newer);
        $this->get('/admin/backup/rahasia.txt/unduh')->assertNotFound();
        $this->get('/admin/backup/..%2F..%2Fetc%2Fpasswd/unduh')->assertNotFound();
        $this->get(route('admin.backup.download', 'agravent-backup-2020-01-01_000000.zip'))->assertNotFound();
        $this->assertNull(BackupArchive::find('../'.$newer));
    }

    public function test_disabled_server_explains_where_backup_is_available(): void
    {
        config(['backup.enabled' => false, 'backup.path' => '/folder-tidak-ada']);
        BackupLog::create([
            'jenis_operasi' => 'backup', 'tipe_backup' => 'manual', 'status_operasi' => 'berhasil',
            'executed_by' => $this->admin->id_user, 'executed_at' => now(), 'lokasi_penyimpanan' => 'arsip-lama.zip',
        ]);
        $name = 'agravent-backup-2026-12-27_010000.zip';

        $this->switchTo($this->admin)->get(route('admin.backup.index'))->assertOk()
            ->assertSee('hanya tersedia di server utama')->assertSee('arsip-lama.zip')
            ->assertDontSee('Backup Sekarang')->assertDontSee('Belum ada arsip backup');
        $this->post(route('admin.backup.store'))->assertRedirect(route('admin.backup.index'))
            ->assertSessionHas('error', 'Backup dan restore hanya tersedia di server utama.');
        $this->post(route('admin.backup.restore', $name))->assertRedirect(route('admin.backup.index'))->assertSessionHas('error');
        $this->get(route('admin.backup.download', $name))->assertNotFound();

        $this->assertSame(1, BackupLog::count());
        Process::assertNothingRan();
    }

    /**
     * @param  array<string, string>  $config
     */
    #[DataProvider('forbiddenTargets')]
    public function test_only_local_test_database_is_an_allowed_target(string $reason, array $config): void
    {
        $this->assertNull(RestoreBackup::refusalReason());

        $original = array_map(config(...), array_combine(array_keys($config), array_keys($config)));
        config($config);
        $actual = RestoreBackup::refusalReason();
        config($original);

        $this->assertSame($reason, $actual);
    }

    public function test_refused_restore_is_logged_and_runs_nothing(): void
    {
        $name = $this->archive('2026-12-27_010000');
        config(['database.connections.db_uji.host' => 'aws-0-ap.pooler.supabase.com']);

        $this->artisan('backup:restore-uji', ['arsip' => $name])->assertFailed();

        $log = BackupLog::sole();
        $this->assertSame(['restore', 'gagal', $this->admin->id_user], [$log->jenis_operasi, $log->status_operasi, $log->executed_by]);
        $this->assertSame('Restore ditolak: target menunjuk ke host Supabase. Restore hanya boleh ke database uji lokal.', $log->catatan);
        Process::assertNothingRan();
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function forbiddenTargets(): array
    {
        $host = 'database.connections.db_uji.host';

        return [
            'host supabase' => ['target menunjuk ke host Supabase', [$host => 'aws-0-ap.pooler.SUPABASE.com']],
            'host utama' => ['target menunjuk ke host database utama', [$host => 'DB.utama']],
            'koneksi default' => ['target adalah koneksi default aplikasi', ['database.default' => 'db_uji']],
            'host lain' => ['target bukan container db-uji', [$host => '10.0.0.5']],
            'url mengganti host' => ['target bukan container db-uji', ['database.connections.db_uji.url' => 'postgres://lain/db']],
        ];
    }

    public function test_damaged_archive_is_rejected_before_database_is_touched(): void
    {
        $name = $this->archive('2026-12-27_010000');

        $this->switchTo($this->admin)->post(route('admin.backup.restore', $name))
            ->assertRedirect(route('admin.backup.index'))->assertSessionHas('error');

        $this->assertStringContainsString('rusak', BackupLog::sole()->catatan);
        Process::assertNothingRan();
    }

    public function test_failed_backup_is_logged_without_password(): void
    {
        config(['database.connections.lain.password' => 'ISOLATION LEVEL']);

        $this->switchTo($this->admin)->post(route('admin.backup.store'))
            ->assertRedirect(route('admin.backup.index'))->assertSessionHas('error');

        $log = BackupLog::sole();
        $this->assertSame(['backup', 'manual', 'gagal', null], [$log->jenis_operasi, $log->tipe_backup, $log->status_operasi, $log->ukuran_byte]);
        $this->assertStringContainsString('SET TRANSACTION ***', $log->catatan);
        $this->assertStringNotContainsString('ISOLATION LEVEL', $log->catatan);
        $this->assertSame([], glob("{$this->directory}/*"));
        $this->get(route('admin.backup.index'))->assertSee('Gagal')->assertSee('Admin Pertama');
    }

    public function test_scheduled_backup_uses_first_admin_and_skips_recent_archive(): void
    {
        $this->createUser('admin');
        $this->archive('2026-12-26_103000');
        $this->artisan('backup:buat', ['--otomatis' => true, '--jika-perlu' => true])->assertSuccessful();
        $this->assertSame(0, BackupLog::count());

        $this->travel(10)->minutes();
        $this->artisan('backup:buat', ['--otomatis' => true, '--jika-perlu' => true]);
        $log = BackupLog::sole();
        $this->assertSame(['otomatis', $this->admin->id_user], [$log->tipe_backup, $log->executed_by]);
    }

    public function test_only_one_operation_runs_at_a_time(): void
    {
        $lock = fopen("{$this->directory}/.kunci", 'c');
        flock($lock, LOCK_EX);

        $this->assertSame(CreateBackup::BUSY, Artisan::call('backup:buat'));
        $this->assertSame(0, BackupLog::count());
    }

    public function test_only_seven_newest_archives_are_kept(): void
    {
        foreach (range(10, 18) as $day) {
            $this->archive("2026-12-{$day}_010000");
        }
        file_put_contents("{$this->directory}/agravent-backup-catatan.zip", 'bukan arsip');

        $this->assertSame(2, BackupArchive::prune());
        $names = BackupArchive::all()->pluck('name');
        $this->assertCount(7, $names);
        $this->assertSame('agravent-backup-2026-12-12_010000.zip', $names->last());
        $this->assertFileExists("{$this->directory}/agravent-backup-catatan.zip");
    }

    private function archive(string $time): string
    {
        $name = "agravent-backup-{$time}.zip";
        file_put_contents("{$this->directory}/{$name}", 'isi arsip');

        return $name;
    }
}
