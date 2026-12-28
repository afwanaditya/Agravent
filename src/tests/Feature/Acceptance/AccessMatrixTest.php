<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventEvaluation;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Organizer;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use App\Models\User;
use App\Models\UserGuide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;

/**
 * Matriks hak akses SRS bab 2.3. Daftar peran ditulis ulang di sini, bukan dibaca
 * dari middleware, supaya kesalahan pada route ikut ketahuan.
 */
#[Group('KF-03')]
class AccessMatrixTest extends AuthTestCase
{
    private const ROLES = ['admin', 'kepala_dinas', 'staf_dinas', 'penyelenggara', 'masyarakat'];

    private const ADMIN = ['admin'];

    private const STAFF = ['staf_dinas'];

    private const HEAD = ['kepala_dinas'];

    private const ORGANIZER = ['penyelenggara'];

    private const MATRIX = [
        'dashboard' => self::ROLES,
        'password.edit' => self::ROLES,
        'password.update' => self::ROLES,
        'panduan.index' => self::ROLES,
        'panduan.show' => self::ROLES,
        'admin.dashboard' => self::ADMIN,
        'admin.akun.index' => self::ADMIN,
        'admin.akun.create' => self::ADMIN,
        'admin.akun.store' => self::ADMIN,
        'admin.akun.edit' => self::ADMIN,
        'admin.akun.update' => self::ADMIN,
        'admin.akun.activate' => self::ADMIN,
        'admin.akun.deactivate' => self::ADMIN,
        'admin.akun.reset-password' => self::ADMIN,
        'admin.log.index' => self::ADMIN,
        'admin.log.show' => self::ADMIN,
        'admin.backup.index' => self::ADMIN,
        'admin.backup.store' => self::ADMIN,
        'admin.backup.restore' => self::ADMIN,
        'admin.backup.download' => self::ADMIN,
        'admin.panduan.index' => self::ADMIN,
        'admin.panduan.create' => self::ADMIN,
        'admin.panduan.store' => self::ADMIN,
        'admin.panduan.edit' => self::ADMIN,
        'admin.panduan.update' => self::ADMIN,
        'admin.panduan.destroy' => self::ADMIN,
        'kepala_dinas.dashboard' => self::HEAD,
        'persetujuan.index' => self::HEAD,
        'izin.decide' => self::HEAD,
        'staf_dinas.dashboard' => self::STAFF,
        'staf_dinas.kategori.index' => self::STAFF,
        'staf_dinas.kategori.create' => self::STAFF,
        'staf_dinas.kategori.store' => self::STAFF,
        'staf_dinas.kategori.edit' => self::STAFF,
        'staf_dinas.kategori.update' => self::STAFF,
        'staf_dinas.kategori.destroy' => self::STAFF,
        'staf_dinas.kategori.activate' => self::STAFF,
        'staf_dinas.kategori.deactivate' => self::STAFF,
        'staf_dinas.lokasi.index' => self::STAFF,
        'staf_dinas.lokasi.create' => self::STAFF,
        'staf_dinas.lokasi.store' => self::STAFF,
        'staf_dinas.lokasi.edit' => self::STAFF,
        'staf_dinas.lokasi.update' => self::STAFF,
        'staf_dinas.lokasi.destroy' => self::STAFF,
        'staf_dinas.lokasi.activate' => self::STAFF,
        'staf_dinas.lokasi.deactivate' => self::STAFF,
        'staf_dinas.penyelenggara.index' => self::STAFF,
        'staf_dinas.penyelenggara.create' => self::STAFF,
        'staf_dinas.penyelenggara.store' => self::STAFF,
        'staf_dinas.penyelenggara.edit' => self::STAFF,
        'staf_dinas.penyelenggara.update' => self::STAFF,
        'staf_dinas.penyelenggara.destroy' => self::STAFF,
        'staf_dinas.penyelenggara.activate' => self::STAFF,
        'staf_dinas.penyelenggara.deactivate' => self::STAFF,
        'verifikasi.index' => self::STAFF,
        'izin.verify' => self::STAFF,
        'event.status.update' => self::STAFF,
        'promosi.index' => self::STAFF,
        'promosi.edit' => self::STAFF,
        'promosi.update' => self::STAFF,
        'validasi.index' => self::STAFF,
        'validasi.update' => self::STAFF,
        'penyelenggara.dashboard' => self::ORGANIZER,
        'izin.index' => self::ORGANIZER,
        'izin.create' => self::ORGANIZER,
        'izin.store' => self::ORGANIZER,
        'izin.resubmit' => self::ORGANIZER,
        'event.resubmit' => self::ORGANIZER,
        'masyarakat.dashboard' => ['masyarakat'],
        'event.index' => ['staf_dinas', 'penyelenggara'],
        'event.create' => ['staf_dinas', 'penyelenggara'],
        'event.store' => ['staf_dinas', 'penyelenggara'],
        'event.edit' => ['staf_dinas', 'penyelenggara'],
        'event.update' => ['staf_dinas', 'penyelenggara'],
        'evaluasi.index' => ['staf_dinas', 'penyelenggara'],
        'evaluasi.show' => ['staf_dinas', 'penyelenggara'],
        'evaluasi.edit' => ['staf_dinas', 'penyelenggara'],
        'evaluasi.update' => ['staf_dinas', 'penyelenggara'],
        'kalender.index' => ['staf_dinas', 'kepala_dinas'],
        'laporan.index' => ['staf_dinas', 'kepala_dinas'],
        'laporan.pdf' => ['staf_dinas', 'kepala_dinas'],
        'laporan.csv' => ['staf_dinas', 'kepala_dinas'],
        'event.show' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
        'izin.show' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
        'dokumen.show' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
        'dokumen.download' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
        'notifikasi.index' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
        'notifikasi.read-all' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
        'notifikasi.open' => ['staf_dinas', 'kepala_dinas', 'penyelenggara'],
    ];

    /**
     * Route milik penyelenggara yang membawa data event atau izin tertentu.
     */
    private const OWNED_ROUTES = [
        'event.show', 'event.edit', 'event.update', 'event.resubmit', 'evaluasi.show', 'evaluasi.edit', 'evaluasi.update',
        'izin.show', 'izin.resubmit', 'dokumen.show', 'dokumen.download', 'notifikasi.open',
    ];

    private string $backupDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-06-01 03:00:00');
        Process::fake();
        $this->backupDirectory = sys_get_temp_dir().'/uji-akses-'.bin2hex(random_bytes(6));
        mkdir($this->backupDirectory);
        config(['backup.path' => $this->backupDirectory]);
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($this->backupDirectory));
    }

    #[TestDox('Setiap route yang butuh login tercantum di matriks')]
    public function test_every_protected_route_is_in_the_matrix(): void
    {
        $protected = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RegisteredRoute $route): bool => in_array('auth', $route->gatherMiddleware(), true))
            ->map(fn (RegisteredRoute $route): ?string => $route->getName())
            ->reject(fn (?string $name): bool => $name === 'logout');

        $this->assertEqualsCanonicalizing(array_keys(self::MATRIX), $protected->values()->all());
    }

    /**
     * @param  array<int, string>  $allowedRoles
     */
    #[DataProvider('matrix')]
    #[TestDox('Peran yang tidak berhak mendapat 403, tamu diarahkan ke login')]
    public function test_route_is_only_open_to_permitted_roles(string $route, array $allowedRoles): void
    {
        $this->request($route, Organizer::factory()->create()->user, null)->assertRedirect('/login');

        foreach (self::ROLES as $role) {
            $user = $this->createUser($role);
            $owner = Organizer::factory()->create($role === 'penyelenggara' ? ['id_user' => $user->id_user] : [])->user;
            $status = $this->request($route, $owner, $user)->getStatusCode();

            if (in_array($role, $allowedRoles, true)) {
                $this->assertContains($status, [200, 302], "{$role} seharusnya boleh membuka {$route}, tetapi mendapat {$status}.");
            } else {
                $this->assertSame(403, $status, "{$role} seharusnya ditolak di {$route}, tetapi mendapat {$status}.");
            }
        }
    }

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function matrix(): array
    {
        $cases = [];

        foreach (self::MATRIX as $route => $roles) {
            $cases[$route] = [$route, $roles];
        }

        return $cases;
    }

    #[DataProvider('ownedRoutes')]
    #[TestDox('Penyelenggara mendapat 403 untuk data milik penyelenggara lain')]
    public function test_organizer_cannot_reach_data_of_another_organizer(string $route): void
    {
        $owner = Organizer::factory()->create()->user;
        $stranger = Organizer::factory()->create()->user;

        $this->request($route, $owner, $stranger)->assertForbidden();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ownedRoutes(): array
    {
        return array_map(fn (string $route): array => [$route], array_combine(self::OWNED_ROUTES, self::OWNED_ROUTES));
    }

    #[TestDox('Daftar dan formulir penyelenggara tidak memuat data penyelenggara lain')]
    public function test_lists_do_not_leak_data_of_another_organizer(): void
    {
        $permit = PermitApplication::factory()->for(Event::factory()->create(['status_event' => 'terpublikasi']))->create();
        $unsubmitted = Event::factory()->for($permit->event->organizer)->create();
        $permit->transitionTo('perlu_revisi', $this->createUser('staf_dinas'), 'Catatan rahasia');
        $stranger = Organizer::factory()->create()->user;
        $this->switchTo($stranger);

        foreach (['/penyelenggara/dashboard', '/kelola-event', '/pengajuan-izin', '/pengajuan-izin/tambah', '/evaluasi-event', '/notifikasi'] as $url) {
            $page = $this->get($url)->assertOk();

            foreach ([$permit->event->nama_event, $unsubmitted->nama_event, $permit->nomor_pengajuan, 'Catatan rahasia'] as $secret) {
                $page->assertDontSee($secret);
            }
        }

        $this->post('/pengajuan-izin', ['id_event' => $unsubmitted->id_event])->assertSessionHasErrors('id_event');
        $this->assertDatabaseCount('permit_applications', 1);
    }

    /**
     * Mengirim request dengan method aslinya ke data milik $owner.
     */
    private function request(string $name, User $owner, ?User $actingUser): TestResponse
    {
        $method = Route::getRoutes()->getByName($name)->methods()[0];
        $url = route($name, $this->target($name, $owner, $actingUser));
        $this->flushSession();
        $actingUser === null ? $this->app['auth']->forgetGuards() : $this->actingAs($actingUser);

        return $this->call($method, $url);
    }

    private function target(string $name, User $owner, ?User $actingUser): Model|string|null
    {
        return match (true) {
            preg_match('/^(staf_dinas\.\w+|admin\.\w+)\.(index|create|store)$/', $name) === 1 => null,
            str_starts_with($name, 'staf_dinas.kategori.') => EventCategory::factory()->create(),
            str_starts_with($name, 'staf_dinas.lokasi.') => Location::factory()->create(),
            str_starts_with($name, 'staf_dinas.penyelenggara.') => Organizer::factory()->create(),
            str_starts_with($name, 'admin.akun.') => $this->createUser(),
            str_starts_with($name, 'admin.backup.') => $this->archive(),
            str_starts_with($name, 'admin.panduan.'), $name === 'panduan.show' => UserGuide::factory()->create(),
            $name === 'admin.log.show' => $this->auditLog($owner),
            $name === 'notifikasi.open' => $this->notification($actingUser?->hasRole('staf_dinas', 'kepala_dinas') ? $actingUser : $owner),
            str_starts_with($name, 'dokumen.') => $this->permit($owner, 'diajukan')->documents()->sole(),
            $name === 'izin.show', $name === 'izin.verify' => $this->permit($owner, 'diajukan'),
            $name === 'izin.decide' => $this->permit($owner, 'menunggu_keputusan'),
            $name === 'izin.resubmit' => $this->permit($owner, 'perlu_revisi'),
            in_array($name, ['event.edit', 'event.update', 'event.show', 'event.status.update'], true) => $this->event($owner, 'draft'),
            $name === 'event.resubmit' => $this->event($owner, 'revisi'),
            in_array($name, ['promosi.edit', 'promosi.update', 'evaluasi.edit', 'evaluasi.update'], true) => $this->event($owner, 'terpublikasi'),
            in_array($name, ['evaluasi.show', 'validasi.update'], true) => EventEvaluation::factory()
                ->create(['id_event' => $this->event($owner, 'terpublikasi')->id_event, 'submitted_by' => $owner->id_user])->event,
            default => null,
        };
    }

    private function event(User $owner, string $status): Event
    {
        return Event::factory()->create(['id_penyelenggara' => $owner->organizer->id_penyelenggara, 'status_event' => $status]);
    }

    private function permit(User $owner, string $status): PermitApplication
    {
        $permit = PermitApplication::factory()->for($this->event($owner, 'draft'))->create(['status_izin' => $status]);
        $document = PermitDocument::factory()->create([
            'id_izin' => $permit->id_izin, 'status_dokumen' => $status === 'perlu_revisi' ? 'perlu_revisi' : 'menunggu',
        ]);
        Storage::disk(PermitDocument::DISK)->put($document->path_file, '%PDF-1.4');

        return $permit;
    }

    private function notification(User $recipient): Notification
    {
        return Notification::create(['id_user' => $recipient->id_user, 'judul' => 'Judul', 'pesan' => 'Pesan']);
    }

    private function auditLog(User $actor): AuditLog
    {
        return AuditLog::create([
            'id_user' => $actor->id_user, 'aksi' => 'edit_akun', 'nama_tabel' => 'users', 'record_id' => '1', 'ip_address' => '127.0.0.1',
        ]);
    }

    private function archive(): string
    {
        $name = 'agravent-backup-2027-05-31_010000.zip';
        file_put_contents("{$this->backupDirectory}/{$name}", 'arsip');

        return $name;
    }
}
