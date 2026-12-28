<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;

/**
 * Pencatatan perubahan data event, data master, promosi, dan password sendiri.
 */
#[Group('KF-20')]
class DataChangeAuditTest extends AuthTestCase
{
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = $this->createUser('staf_dinas');
    }

    /**
     * @param  array<string, string>  $changes
     * @return array<string, mixed>
     */
    private function eventInput(Event $event, array $changes = []): array
    {
        return [
            ...$event->only(['nama_event', 'deskripsi', 'id_kategori', 'id_lokasi', 'waktu_mulai', 'waktu_selesai', 'penanggung_jawab']),
            'tanggal_mulai' => $event->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $event->tanggal_selesai->toDateString(),
            ...$changes,
        ];
    }

    #[TestDox('Perubahan jadwal event mencatat hanya kolom yang berubah, sebelum dan sesudah')]
    public function test_kf20_schedule_change_is_logged(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $input = $this->eventInput($event, ['tanggal_selesai' => '2027-05-04', 'waktu_mulai' => '10:00', 'alasan_perubahan' => 'Hujan.']);

        $this->actingAs($this->staff)->put("/kelola-event/{$event->id_event}", $input)->assertSessionHasNoErrors();

        $log = AuditLog::sole();
        $this->assertSame(['edit_event', 'events', (string) $event->id_event, $this->staff->id_user], [$log->aksi, $log->nama_tabel, $log->record_id, $log->id_user]);
        $this->assertEquals(['tanggal_selesai' => '2027-05-03', 'waktu_mulai' => '09:00', 'alasan_perubahan' => null], $log->data_sebelum);
        $this->assertEquals(['tanggal_selesai' => '2027-05-04', 'waktu_mulai' => '10:00', 'alasan_perubahan' => 'Hujan.'], $log->data_sesudah);
    }

    #[TestDox('Event baru dan perubahan lokasinya tercatat, dengan nama lokasi di detail log')]
    public function test_kf20_new_event_and_location_change_are_logged(): void
    {
        $organizer = Organizer::factory()->create();
        $input = $this->eventInput(Event::factory()->make([
            'id_kategori' => EventCategory::factory()->create()->id_kategori, 'id_lokasi' => Location::factory()->create()->id_lokasi,
        ]));
        $newLocation = Location::factory()->create(['nama_lokasi' => 'Lokasi Pengganti']);

        $this->actingAs($organizer->user)->post('/kelola-event', $input)->assertSessionHasNoErrors();
        $event = Event::sole();
        $this->put("/kelola-event/{$event->id_event}", [...$input, 'id_lokasi' => $newLocation->id_lokasi])->assertSessionHasNoErrors();

        [$created, $edited] = AuditLog::orderBy('id_log')->get()->all();
        $this->assertSame(['tambah_event', null, 'draft'], [$created->aksi, $created->data_sebelum, $created->data_sesudah['status_event']]);
        $this->assertSame(['id_lokasi' => $newLocation->id_lokasi], $edited->data_sesudah);
        $this->switchTo($this->createUser('admin'))->get("/admin/log-audit/{$edited->id_log}")->assertOk()->assertSee(['Edit event', 'Lokasi Pengganti']);
        $this->get("/admin/log-audit/{$created->id_log}")->assertOk()->assertSee($organizer->nama_organisasi);
    }

    #[TestDox('Menyimpan tanpa perubahan tidak membuat log')]
    public function test_kf20_saving_without_changes_is_not_logged(): void
    {
        $event = Event::factory()->create();
        $this->actingAs($this->staff);

        $this->put("/kelola-event/{$event->id_event}", $this->eventInput($event))->assertSessionHasNoErrors();
        $this->put("/staf-dinas/kategori/{$event->id_kategori}", $event->category->only(['nama_kategori', 'deskripsi']))->assertSessionHasNoErrors();
        $this->patch("/staf-dinas/kategori/{$event->id_kategori}/aktifkan");

        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('masterData')]
    #[TestDox('Tambah, edit, nonaktifkan, aktifkan, dan hapus data master tercatat')]
    public function test_kf20_master_data_changes_are_logged(string $resource, string $nameField, array $input): void
    {
        if ($resource === 'penyelenggara') {
            $input['id_user'] = $this->createUser()->id_user;
        }

        $this->actingAs($this->staff)->post("/staf-dinas/{$resource}", $input)->assertSessionHasNoErrors();
        $url = "/staf-dinas/{$resource}/".AuditLog::sole()->record_id;
        $this->put($url, [...$input, $nameField => 'Nama Baru'])->assertSessionHasNoErrors();
        $this->patch("{$url}/nonaktifkan");
        $this->patch("{$url}/aktifkan");
        $this->delete($url);

        $logs = AuditLog::orderBy('id_log')->get();
        $this->assertSame(
            ["tambah_{$resource}", "edit_{$resource}", "nonaktifkan_{$resource}", "aktifkan_{$resource}", "hapus_{$resource}"],
            $logs->pluck('aksi')->all(),
        );
        $this->assertSame([[$nameField => $input[$nameField]], [$nameField => 'Nama Baru']], [$logs[1]->data_sebelum, $logs[1]->data_sesudah]);
        $this->assertSame(['Nama Baru', null], [$logs[4]->data_sebelum[$nameField], $logs[4]->data_sesudah]);

        foreach ($logs as $log) {
            $this->assertArrayHasKey($log->aksi, AuditLog::ACTION_LABELS);
        }
    }

    /**
     * @return array<string, array{string, string, array<string, string>}>
     */
    public static function masterData(): array
    {
        return [
            'kategori' => ['kategori', 'nama_kategori', ['nama_kategori' => 'Kuliner']],
            'lokasi' => ['lokasi', 'nama_lokasi', ['nama_lokasi' => 'Alun-Alun', 'alamat' => 'Jl. Uji', 'kecamatan' => 'Kraton', 'kapasitas' => '100']],
            'penyelenggara' => ['penyelenggara', 'nama_organisasi', [
                'nama_organisasi' => 'Komunitas', 'jenis_penyelenggara' => 'Komunitas', 'nama_pic' => 'Sari', 'kontak_pic' => '0812', 'status_verifikasi' => 'terverifikasi',
            ]],
        ];
    }

    #[TestDox('Penghapusan data master yang ditolak tidak membuat log')]
    public function test_kf20_refused_deletion_is_not_logged(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->staff)->delete("/staf-dinas/lokasi/{$event->id_lokasi}")->assertSessionHas('error');

        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[TestDox('Pembuatan promosi serta perubahan poster dan status publikasi tercatat')]
    public function test_kf20_promotion_changes_are_logged(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $url = "/kelola-event/{$event->id_event}/promosi";
        $input = ['judul_promosi' => 'Judul', 'deskripsi_publik' => 'Isi', 'info_pelaksanaan' => 'Gratis', 'status_publikasi' => 'tayang'];
        $this->actingAs($this->staff);

        $this->put($url, $input)->assertSessionHasNoErrors();
        $this->put($url, [...$input, 'status_publikasi' => 'nonaktif', 'poster' => UploadedFile::fake()->image('p.png', 50, 50)])->assertSessionHasNoErrors();

        [$created, $edited] = AuditLog::orderBy('id_log')->get()->all();
        $this->assertSame(['tambah_promosi', $event->id_event], [$created->aksi, $created->data_sesudah['id_event']]);
        $this->assertSame('edit_promosi', $edited->aksi);
        $this->assertEqualsCanonicalizing(['status_publikasi', 'poster_path'], array_keys($edited->data_sesudah));
        $this->assertEquals(['status_publikasi' => 'tayang', 'poster_path' => null], $edited->data_sebelum);
    }

    #[Group('KF-01')]
    #[TestDox('Ubah password sendiri tercatat tanpa password maupun hash')]
    public function test_kf20_own_password_change_is_logged_without_secrets(): void
    {
        $input = ['password_lama' => 'salah', 'password' => 'RahasiaBaru1', 'password_confirmation' => 'RahasiaBaru1'];
        $this->actingAs($this->staff)->put('/ubah-password', $input)->assertSessionHasErrors('password_lama');
        $this->assertDatabaseCount('audit_logs', 0);

        $this->put('/ubah-password', [...$input, 'password_lama' => 'password'])->assertSessionHasNoErrors();

        $log = AuditLog::sole();
        $this->assertSame(['ubah_password', $this->staff->id_user, (string) $this->staff->id_user], [$log->aksi, $log->id_user, $log->record_id]);
        $this->assertSame([null, null], [$log->data_sebelum, $log->data_sesudah]);
        $this->assertStringNotContainsString('RahasiaBaru1', $log->toJson());
        $this->switchTo($this->createUser('admin'))->get("/admin/log-audit/{$log->id_log}")->assertSee('Isinya tidak pernah dicatat di log.');
    }
}
