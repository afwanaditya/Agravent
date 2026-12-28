<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\PermitApplication;
use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-20')]
class AuditLogTest extends AuthTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-27 03:00:00');
        $this->admin = $this->createUser('admin', ['nama_lengkap' => 'Admin Utama']);
    }

    public function test_only_admin_can_read_logs(): void
    {
        $log = $this->log();
        $this->get(route('admin.log.index'))->assertRedirect(route('login'));

        foreach (['staf_dinas', 'kepala_dinas', 'penyelenggara', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role))->get(route('admin.log.index'))->assertForbidden();
            $this->get(route('admin.log.show', $log))->assertForbidden();
        }
    }

    public function test_all_required_actions_are_logged_without_password(): void
    {
        $staff = $this->createUser('staf_dinas');
        $head = $this->createUser('kepala_dinas');
        $target = $this->createUser();
        $account = ['nama_lengkap' => 'Akun Baru', 'email' => 'baru@contoh.test', 'id_role' => $target->id_role, 'status_aktif' => '1'];
        $password = ['password' => 'RahasiaSekali1', 'password_confirmation' => 'RahasiaSekali1'];

        $this->switchTo($this->admin)->post(route('admin.akun.store'), [...$account, ...$password])->assertSessionHasNoErrors();
        $this->put(route('admin.akun.update', $target), [...$account, 'email' => 'lain@contoh.test'])->assertSessionHasNoErrors();
        $this->put(route('admin.akun.reset-password', $target), $password)->assertSessionHasNoErrors();
        $this->patch(route('admin.akun.deactivate', $target));
        $this->patch(route('admin.akun.activate', $target));

        $permits = PermitApplication::factory()->count(2)->create(['status_izin' => PermitApplication::STATUS_AWAITING_DECISION]);
        $this->switchTo($head)->put(route('izin.decide', $permits[0]), ['keputusan' => 'disetujui'])->assertSessionHasNoErrors();
        $this->put(route('izin.decide', $permits[1]), ['keputusan' => 'ditolak', 'alasan_keputusan' => 'Dokumen kurang.'])->assertSessionHasNoErrors();

        $this->switchTo($staff)->patch(route('event.status.update', $permits[0]->event), ['status_event' => 'terpublikasi'])->assertSessionHasNoErrors();

        foreach (['tervalidasi', 'revisi'] as $status) {
            $event = Event::factory()->create(['status_event' => 'terpublikasi', 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-02']);
            EventEvaluation::factory()->for($event)->create();
            $this->put(route('validasi.update', $event), ['status_validasi' => $status, 'catatan_validasi' => 'Catatan'])->assertSessionHasNoErrors();
        }

        $this->assertSame([
            'tambah_akun', 'edit_akun', 'reset_password', 'nonaktifkan_akun', 'aktifkan_akun',
            'APPROVE_PERMIT', 'REJECT_PERMIT', 'ubah_status_event', 'VALIDATE_EVAL', 'RETURN_EVAL',
        ], AuditLog::orderBy('id_log')->pluck('aksi')->all());

        $stored = AuditLog::all()->toJson();
        $this->assertStringNotContainsString('password_hash', $stored);
        $this->assertStringNotContainsString('RahasiaSekali1', $stored);
        $this->assertStringNotContainsString('$2y$', $stored);

        $page = $this->switchTo($this->admin)->get(route('admin.log.index'))->assertOk();
        $page->assertSeeInOrder(['Kembalikan evaluasi', 'Validasi evaluasi', 'Ubah status event', 'Tolak izin', 'Setujui izin', 'Tambah akun']);
    }

    public function test_password_fields_are_removed_for_any_table(): void
    {
        $this->actingAs($this->admin);
        $log = AuditLog::record('uji', Event::factory()->create(), ['nama' => 'a', 'Password' => 'x'], ['nama' => 'b', 'remember_token' => 'y']);

        $this->assertSame([['nama' => 'a'], ['nama' => 'b']], [$log->data_sebelum, $log->data_sesudah]);
    }

    public function test_logs_can_be_filtered(): void
    {
        $staff = $this->createUser('staf_dinas', ['nama_lengkap' => 'Staf Satu']);
        $first = $this->log(['created_at' => '2026-12-24 17:00:00']);
        $second = $this->log(['created_at' => '2026-12-25 16:59:59', 'id_user' => $staff->id_user, 'aksi' => 'ubah_status_event', 'nama_tabel' => 'events']);
        $third = $this->log(['created_at' => '2026-12-25 17:00:00']);

        $cases = [
            [[], [$third, $second, $first]],
            [['dari' => '2026-12-25', 'sampai' => '2026-12-25'], [$second, $first]],
            [['dari' => '2026-12-26'], [$third]],
            [['sampai' => '2026-12-24'], []],
            [['pelaku' => (string) $staff->id_user], [$second]],
            [['aksi' => 'tambah_akun'], [$third, $first]],
            [['tabel' => 'events'], [$second]],
            [['tabel' => 'events', 'aksi' => 'tambah_akun'], []],
            [['dari' => 'salah', 'pelaku' => ['1'], 'aksi' => 'tidak ada'], [$third, $second, $first]],
        ];

        foreach ($cases as [$filters, $expected]) {
            $logs = $this->switchTo($this->admin)->get(route('admin.log.index', $filters))->assertOk()->viewData('logs');
            $this->assertSame(array_map(fn (AuditLog $log): int => $log->id_log, $expected), $logs->modelKeys());
        }
    }

    public function test_pagination_keeps_filters(): void
    {
        foreach (range(1, 26) as $ignored) {
            $this->log();
        }

        $this->switchTo($this->admin)->get(route('admin.log.index', ['aksi' => 'tambah_akun']))
            ->assertSee('Halaman 1 dari 2')->assertSee('aksi=tambah_akun&amp;page=2', false);
    }

    public function test_detail_highlights_changed_fields(): void
    {
        $log = $this->log([
            'data_sebelum' => ['status_izin' => 'menunggu_keputusan', 'pengambil_keputusan_id' => null, 'alasan_keputusan' => null],
            'data_sesudah' => ['status_izin' => 'disetujui', 'pengambil_keputusan_id' => $this->admin->id_user, 'alasan_keputusan' => null],
        ]);

        $response = $this->switchTo($this->admin)->get(route('admin.log.show', $log))->assertOk()
            ->assertSee("Admin Utama (ID {$this->admin->id_user})")->assertSee('Status izin')->assertSee('(kosong)');
        $this->assertSame([true, true, false], array_column($response->viewData('changes'), 'changed'));
        $this->assertSame(2, substr_count($response->getContent(), '>Berubah<'));

        $created = $this->log(['data_sesudah' => ['status_aktif' => true]]);
        $this->get(route('admin.log.show', $created))->assertSee('Ya');
        $this->get(route('admin.log.show', $this->log(['aksi' => 'reset_password'])))->assertSee('Isinya tidak pernah dicatat');
    }

    public function test_logs_are_append_only(): void
    {
        $methods = collect(Route::getRoutes())
            ->filter(fn (RoutingRoute $route): bool => str_contains($route->uri(), 'log-audit'))
            ->flatMap(fn (RoutingRoute $route): array => $route->methods())->unique()->values()->all();
        $this->assertSame(['GET', 'HEAD'], $methods);

        $log = $this->log();
        $actions = ['ubah' => fn () => $log->update(['aksi' => 'palsu']), 'hapus' => fn () => $log->delete()];

        foreach ($actions as $action) {
            try {
                $action();
                $this->fail('Log audit seharusnya tidak dapat diubah atau dihapus.');
            } catch (LogicException) {
                $this->assertSame('tambah_akun', AuditLog::findOrFail($log->id_log)->aksi);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function log(array $values = []): AuditLog
    {
        return AuditLog::forceCreate([
            'id_user' => $this->admin->id_user, 'aksi' => 'tambah_akun', 'nama_tabel' => 'users', 'record_id' => '1', 'ip_address' => '127.0.0.1', ...$values,
        ]);
    }
}
