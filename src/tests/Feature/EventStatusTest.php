<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\PermitApplication;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-07')]
class EventStatusTest extends AuthTestCase
{
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = $this->createUser('staf_dinas');
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('statusChangeProvider')]
    public function test_staff_can_change_status_and_it_is_audited(array $input): void
    {
        $event = Event::factory()->create();
        PermitApplication::factory()->create(['id_event' => $event->id_event, 'status_izin' => 'disetujui']);
        $url = "/kelola-event/{$event->id_event}";

        $this->actingAs($this->staff)->get($url)->assertOk()->assertSee('Ubah status');
        $this->patch("{$url}/status", $input)->assertSessionHasNoErrors()->assertRedirect($url);

        $this->assertDatabaseHas('events', ['id_event' => $event->id_event, ...$input]);
        $log = AuditLog::sole();
        $this->assertSame(
            ['ubah_status_event', 'events', (string) $event->id_event, $this->staff->id_user, '127.0.0.1'],
            [$log->aksi, $log->nama_tabel, $log->record_id, $log->id_user, $log->ip_address],
        );
        $this->assertSame('draft', $log->data_sebelum['status_event']);
        $this->assertEquals($input, $log->data_sesudah);
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function statusChangeProvider(): array
    {
        return [
            'revisi' => [['status_event' => 'revisi', 'catatan_kelengkapan' => 'Lengkapi deskripsi.']],
            'terpublikasi' => [['status_event' => 'terpublikasi']],
            'dibatalkan' => [['status_event' => 'dibatalkan', 'alasan_perubahan' => 'Cuaca buruk.']],
            'diarsipkan' => [['status_event' => 'diarsipkan']],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidStatusProvider')]
    public function test_invalid_status_change_is_rejected(array $input, string $field, string $message): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->staff)->patch("/kelola-event/{$event->id_event}/status", $input)
            ->assertSessionHasErrors([$field => $message]);

        $this->assertSame('draft', $event->refresh()->status_event);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidStatusProvider(): array
    {
        return [
            'status kosong' => [[], 'status_event', 'Status wajib diisi.'],
            'status draft' => [['status_event' => 'draft'], 'status_event', 'Status yang dipilih tidak valid.'],
            'revisi tanpa catatan' => [['status_event' => 'revisi'], 'catatan_kelengkapan', 'Catatan revisi wajib diisi.'],
            'batal tanpa alasan' => [['status_event' => 'dibatalkan'], 'alasan_perubahan', 'Alasan pembatalan wajib diisi.'],
        ];
    }

    public function test_publishing_requires_an_approved_permit(): void
    {
        $event = Event::factory()->create();
        $url = "/kelola-event/{$event->id_event}/status";
        $message = 'Event belum dapat dipublikasikan karena izinnya belum disetujui.';
        $this->actingAs($this->staff);

        $this->patch($url, ['status_event' => 'terpublikasi'])
            ->assertSessionHasErrors(['status_event' => "{$message} Penyelenggara belum mengajukan izin untuk event ini."]);

        $permit = PermitApplication::factory()->create(['id_event' => $event->id_event, 'nomor_pengajuan' => 'IZN-2027-0001']);

        foreach (['diajukan' => 'Diajukan', 'perlu_revisi' => 'Perlu revisi', 'menunggu_keputusan' => 'Menunggu keputusan', 'ditolak' => 'Ditolak'] as $status => $label) {
            $permit->update(['status_izin' => $status]);
            $this->patch($url, ['status_event' => 'terpublikasi'])
                ->assertSessionHasErrors(['status_event' => "{$message} Status izin IZN-2027-0001 saat ini: {$label}."]);
        }

        $this->assertSame('draft', $event->refresh()->status_event);
        $permit->update(['status_izin' => 'disetujui']);
        $this->patch($url, ['status_event' => 'terpublikasi'])->assertSessionHasNoErrors();
        $this->assertSame('terpublikasi', $event->refresh()->status_event);
    }

    public function test_only_staff_can_change_status(): void
    {
        $event = Event::factory()->create();
        $url = "/kelola-event/{$event->id_event}";
        $users = [$event->organizer->user, ...array_map($this->createUser(...), ['kepala_dinas', 'admin', 'masyarakat'])];

        foreach ($users as $user) {
            $this->switchTo($user)->patch("{$url}/status", ['status_event' => 'terpublikasi'])->assertForbidden();
        }

        $this->assertSame('draft', $event->refresh()->status_event);
    }

    public function test_department_head_has_read_only_access(): void
    {
        $event = Event::factory()->create(['status_event' => 'revisi', 'catatan_kelengkapan' => 'Perbaiki.']);
        $url = "/kelola-event/{$event->id_event}";
        $this->actingAs($this->createUser('kepala_dinas'));

        $this->get($url)->assertOk()->assertDontSee('Ubah status')->assertDontSee('Edit event')->assertDontSee('Ajukan ulang');
        $this->get("{$url}/edit")->assertForbidden();
        $this->put($url, [])->assertForbidden();
        $this->patch("{$url}/ajukan-ulang")->assertForbidden();
    }

    public function test_organizer_sees_revision_note_and_resubmits(): void
    {
        $event = Event::factory()->create(['status_event' => 'revisi', 'catatan_kelengkapan' => 'Lengkapi deskripsi.']);
        $url = "/kelola-event/{$event->id_event}";
        $owner = $event->organizer->user;

        $this->actingAs($owner)->get($url)->assertSee('Lengkapi deskripsi.')->assertSee('Ajukan ulang');
        $this->patch("{$url}/ajukan-ulang")->assertRedirect($url)->assertSessionHas('status');

        $this->assertSame('draft', $event->refresh()->status_event);
        $log = AuditLog::sole();
        $this->assertSame(['ajukan_ulang_event', $owner->id_user], [$log->aksi, $log->id_user]);
        $this->assertSame([['status_event' => 'revisi'], ['status_event' => 'draft']], [$log->data_sebelum, $log->data_sesudah]);

        $this->patch("{$url}/ajukan-ulang")->assertForbidden();
    }

    public function test_organizer_cannot_resubmit_event_of_another_organizer(): void
    {
        $event = Event::factory()->create(['status_event' => 'revisi']);
        $otherOwner = Event::factory()->create()->organizer->user;

        $this->actingAs($otherOwner)->patch("/kelola-event/{$event->id_event}/ajukan-ulang")->assertForbidden();
    }

    public function test_changing_published_schedule_requires_a_reason(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $url = "/kelola-event/{$event->id_event}";
        $input = [
            ...$event->only(['nama_event', 'deskripsi', 'id_kategori', 'id_lokasi', 'penanggung_jawab']),
            'tanggal_mulai' => '2027-05-01',
            'tanggal_selesai' => '2027-05-03',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '17:00',
        ];
        $this->actingAs($this->staff)->get("{$url}/edit")->assertSee('Alasan perubahan');

        $this->put($url, [...$input, 'nama_event' => 'Nama Baru'])->assertSessionHasNoErrors();
        $this->put($url, [...$input, 'waktu_selesai' => '18:00'])->assertSessionHasErrors('alasan_perubahan');
        $this->put($url, [...$input, 'tanggal_selesai' => '2027-05-04'])->assertSessionHasErrors('alasan_perubahan');
        $this->put($url, [...$input, 'tanggal_selesai' => '2027-05-04', 'alasan_perubahan' => 'Tambah satu hari.'])->assertSessionHasNoErrors();

        $event->refresh();
        $this->assertSame('2027-05-04', $event->tanggal_selesai->toDateString());
        $this->assertSame('Tambah satu hari.', $event->alasan_perubahan);

        $this->put($url, [...$input, 'tanggal_selesai' => '2027-05-04', 'alasan_perubahan' => ''])->assertSessionHasNoErrors();
        $this->assertSame('Tambah satu hari.', $event->refresh()->alasan_perubahan);
    }
}
