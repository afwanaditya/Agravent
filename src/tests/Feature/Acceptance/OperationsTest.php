<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\PermitApplication;
use App\Models\Role;
use App\Models\UserGuide;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;

/**
 * Epik 6 PRD: US-20 s.d. US-22. Backup dan restore sungguhan ada di BackupRestoreTest.
 */
class OperationsTest extends AuthTestCase
{
    #[Group('KF-20')]
    #[TestDox('Log memuat pelaku, waktu server, aksi, tabel, dan ringkasan perubahan')]
    public function test_kf20_log_shows_actor_time_action_and_changes(): void
    {
        $this->travelTo('2027-02-01 03:04:05');
        $head = $this->createUser('kepala_dinas', ['nama_lengkap' => 'Kepala Uji']);
        $permit = PermitApplication::factory()->create(['status_izin' => 'menunggu_keputusan']);
        $this->switchTo($head)->put("/pengajuan-izin/{$permit->id_izin}/keputusan", ['keputusan' => 'ditolak', 'alasan_keputusan' => 'Lokasi penuh.']);

        $log = AuditLog::sole();
        $this->assertSame(['menunggu_keputusan', 'ditolak'], [$log->data_sebelum['status_izin'], $log->data_sesudah['status_izin']]);
        $this->switchTo($this->createUser('admin'))->get('/admin/log-audit?pelaku='.$head->id_user)->assertOk()
            ->assertSee(['01/02/2027 10:04:05', 'Kepala Uji', 'Tolak izin']);
        $this->get("/admin/log-audit/{$log->id_log}")->assertOk()->assertSee(['permit_applications', 'menunggu_keputusan', 'Lokasi penuh.']);
    }

    #[Group('KF-20')]
    #[TestDox('Log audit append-only: tidak ada route ubah/hapus dan model menolaknya')]
    public function test_kf20_log_is_append_only(): void
    {
        $this->actingAs($this->createUser('admin'));
        $log = AuditLog::record('edit_akun', $this->createUser(), ['instansi' => 'A'], ['instansi' => 'B']);

        $writeRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RegisteredRoute $route): bool => str_contains($route->uri(), 'log-audit') && array_diff($route->methods(), ['GET', 'HEAD']) !== []);
        $this->assertCount(0, $writeRoutes);

        foreach (['put', 'patch', 'delete'] as $method) {
            $this->{$method}("/admin/log-audit/{$log->id_log}")->assertMethodNotAllowed();
        }

        foreach ([fn () => $log->update(['aksi' => 'diubah']), fn () => $log->delete()] as $change) {
            try {
                $change();
                $this->fail('Log audit seharusnya tidak dapat diubah.');
            } catch (LogicException) {
                $this->assertDatabaseHas('audit_logs', ['id_log' => $log->id_log, 'aksi' => 'edit_akun']);
            }
        }
    }

    #[Group('KF-21')]
    #[TestDox('Backup otomatis terjadwal setiap hari (RPO maksimal 24 jam)')]
    public function test_kf21_backup_is_scheduled_daily(): void
    {
        $daily = collect($this->app->make(Schedule::class)->events())
            ->sole(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'backup:buat') && $event->expression === '0 1 * * *');

        $this->assertSame('Asia/Jakarta', $daily->timezone);
        $this->assertStringContainsString('--otomatis', $daily->command);
        $this->assertLessThanOrEqual(24 * 60, config('backup.max_age_minutes'));
    }

    #[Group('KF-22')]
    #[TestDox('Setiap peran melihat panduannya sendiri dan panduan publik, bukan milik peran lain')]
    public function test_kf22_each_role_sees_its_own_guides(): void
    {
        $guides = Role::where('nama_role', '!=', 'masyarakat')->get()->toBase()
            ->mapWithKeys(fn (Role $role): array => [$role->nama_role => $this->guide("Panduan {$role->nama_role}", $role->id_role)]);
        $public = $this->guide('Panduan umum', null);

        foreach (['kepala_dinas', 'staf_dinas', 'penyelenggara'] as $role) {
            $page = $this->switchTo($this->createUser($role))->get('/panduan-saya')->assertOk()->assertSee(["Panduan {$role}", 'Panduan umum']);
            $this->get("/panduan/{$guides[$role]->id_panduan}/unduh")->assertOk()->assertDownload();

            foreach ($guides->except($role) as $otherRole => $guide) {
                $page->assertDontSee("Panduan {$otherRole}");
                $this->get("/panduan-saya/{$guide->id_panduan}")->assertForbidden();
                $this->get("/panduan/{$guide->id_panduan}/berkas")->assertForbidden();
            }
        }

        $this->switchTo($this->createUser('admin'))->get("/panduan-saya/{$guides['admin']->id_panduan}")->assertOk();
        $this->get("/panduan/{$public->id_panduan}/berkas")->assertOk();
    }

    #[Group('KF-22')]
    #[TestDox('Tamu membaca panduan publik tanpa login, panduan peran ditolak')]
    public function test_kf22_guest_reads_only_public_guides(): void
    {
        $public = $this->guide('Panduan umum', null);
        $private = $this->guide('Panduan staf', Role::where('nama_role', 'staf_dinas')->value('id_role'));

        $this->get('/panduan')->assertOk()->assertSee(['Panduan umum', 'Untuk masyarakat umum', 'PDF', 'Buka', 'Unduh'])->assertDontSee('Panduan staf');
        $this->get("/panduan/{$public->id_panduan}")->assertOk();
        $this->get("/panduan/{$public->id_panduan}/berkas")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get("/panduan/{$private->id_panduan}")->assertForbidden();
        $this->get("/panduan/{$private->id_panduan}/berkas")->assertForbidden();
    }

    #[Group('KF-22')]
    #[TestDox('Daftar panduan publik yang kosong menampilkan keterangan')]
    public function test_kf22_empty_public_guide_list_shows_a_message(): void
    {
        $this->get('/panduan')->assertOk()->assertSee('Belum ada panduan yang tersedia');
    }

    private function guide(string $title, ?int $roleId): UserGuide
    {
        $guide = UserGuide::factory()->create(['judul_panduan' => $title, 'id_role' => $roleId]);
        Storage::disk(UserGuide::DISK)->put($guide->konten_file, '%PDF-1.4');

        return $guide;
    }
}
