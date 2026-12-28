<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

class EventEvaluationTest extends AuthTestCase
{
    private User $staff;

    private User $owner;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-06-01 03:00:00');
        $this->staff = $this->createUser('staf_dinas');
        $this->event = Event::factory()->create(['status_event' => Event::STATUS_PUBLISHED]);
        $this->owner = $this->event->organizer->user;
    }

    #[Group('KF-16')]
    #[Group('KF-17')]
    public function test_full_flow_from_submission_to_validation(): void
    {
        $otherStaff = $this->createUser('staf_dinas');
        $this->createUser('staf_dinas', ['status_aktif' => false]);

        $this->switchTo($this->owner)->get(route('evaluasi.index'))->assertOk()->assertSee('Isi evaluasi');
        $this->save($this->owner, ['pengunjung_domestik' => '0', 'aksi' => 'kirim'])->assertSessionHasNoErrors();

        $evaluation = EventEvaluation::sole();
        $this->assertSame('menunggu_validasi', $evaluation->status_validasi);
        $this->assertSame(0, $evaluation->pengunjung_domestik);
        $this->assertDatabaseHas('event_evaluations', [
            'pengunjung_mancanegara' => null, 'total_pengunjung' => null, 'rata_lama_tinggal_hari' => null,
            'rata_pengeluaran_rupiah' => null, 'persen_persepsi_positif' => null, 'jumlah_responden' => null,
        ]);
        $this->assertEqualsCanonicalizing([$this->staff->id_user, $otherStaff->id_user], Notification::pluck('id_user')->all());
        $this->save($this->owner)->assertForbidden();

        $this->switchTo($this->staff)->get(route('validasi.index'))->assertOk()->assertSee($this->event->nama_event)->assertSee('Belum Tersedia');
        $this->get(route('evaluasi.show', $this->event))->assertOk()->assertSee('Belum Tersedia')->assertSee('0 orang')->assertSee('Kembalikan untuk Revisi');
        $this->decide(['status_validasi' => 'revisi'])->assertSessionHasErrors('catatan_validasi');
        $this->decide(['status_validasi' => 'revisi', 'catatan_validasi' => 'Lengkapi responden.'])->assertRedirect(route('validasi.index'));

        $evaluation->refresh();
        $this->assertSame(['revisi', 'Lengkapi responden.', null], [$evaluation->status_validasi, $evaluation->catatan_validasi, $evaluation->validator_id]);
        $returned = Notification::latest('id_notifikasi')->first();
        $this->assertSame([$this->owner->id_user, 'Evaluasi event perlu revisi'], [$returned->id_user, $returned->judul]);
        $this->decide(['status_validasi' => 'tervalidasi'])->assertForbidden();

        $this->switchTo($this->owner)->patch(route('notifikasi.open', $returned))->assertRedirect(route('evaluasi.show', $this->event));
        $this->get(route('evaluasi.edit', $this->event))->assertOk()->assertSee('Lengkapi responden.');
        $this->save($this->owner, ['jumlah_responden' => '50'])->assertSessionHasNoErrors();
        $this->assertSame('revisi', $evaluation->refresh()->status_validasi);
        $this->save($this->owner, ['jumlah_responden' => '50', 'aksi' => 'kirim'])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_validasi', $evaluation->refresh()->status_validasi);
        $this->assertNull($evaluation->pengunjung_domestik);

        $this->switchTo($this->staff);
        $this->decide(['status_validasi' => 'tervalidasi', 'catatan_validasi' => 'diabaikan'])->assertSessionHasNoErrors();
        $evaluation->refresh();
        $this->assertSame(['tervalidasi', $this->staff->id_user, null], [$evaluation->status_validasi, $evaluation->validator_id, $evaluation->catatan_validasi]);
        $this->assertNotNull($evaluation->validated_at);
        $this->assertSame('Evaluasi event tervalidasi', Notification::where('id_user', $this->owner->id_user)->latest('id_notifikasi')->value('judul'));
        $this->assertSame(['RETURN_EVAL', 'VALIDATE_EVAL'], AuditLog::orderBy('id_log')->pluck('aksi')->all());

        $this->save($this->owner)->assertForbidden();
        $this->get(route('evaluasi.edit', $this->event))->assertForbidden();
        $this->assertSame(1, EventEvaluation::count());
    }

    #[Group('KF-16')]
    public function test_total_is_calculated_only_when_both_visitor_counts_are_filled(): void
    {
        $this->save($this->owner, ['pengunjung_domestik' => '1200', 'pengunjung_mancanegara' => '0', 'total_pengunjung' => '9'])->assertSessionHasNoErrors();
        $evaluation = EventEvaluation::sole();
        $this->assertSame(['draft', 0, 1200], [$evaluation->status_validasi, $evaluation->pengunjung_mancanegara, $evaluation->total_pengunjung]);
        $this->assertSame(0, Notification::count());

        $this->save($this->owner, ['pengunjung_domestik' => '1200', 'total_pengunjung' => '1500'])->assertSessionHasNoErrors();
        $this->assertSame([null, 1500], [$evaluation->refresh()->pengunjung_mancanegara, $evaluation->total_pengunjung]);

        $this->save($this->owner, ['pengunjung_domestik' => '1200', 'total_pengunjung' => '1000'])->assertSessionHasErrors('total_pengunjung');
    }

    #[Group('KF-16')]
    public function test_decimal_values_are_stored_and_formatted(): void
    {
        $this->save($this->owner, ['rata_lama_tinggal_hari' => '2.5', 'rata_pengeluaran_rupiah' => '350000', 'persen_persepsi_positif' => '100'])->assertSessionHasNoErrors();

        $this->get(route('evaluasi.show', $this->event))->assertSee('2,5 hari')->assertSee('Rp 350.000')->assertSee('100%');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidValues(): array
    {
        return [
            'domestik negatif' => ['pengunjung_domestik', '-1'],
            'mancanegara pecahan' => ['pengunjung_mancanegara', '1.5'],
            'total terlalu besar' => ['total_pengunjung', '2147483648'],
            'lama tinggal negatif' => ['rata_lama_tinggal_hari', '-0.1'],
            'lama tinggal berlebih' => ['rata_lama_tinggal_hari', '1000'],
            'tiga desimal' => ['rata_lama_tinggal_hari', '1.255'],
            'pengeluaran teks' => ['rata_pengeluaran_rupiah', 'seratus'],
            'persepsi di atas 100' => ['persen_persepsi_positif', '100.01'],
            'persepsi negatif' => ['persen_persepsi_positif', '-1'],
            'responden nol' => ['jumlah_responden', '0'],
            'sumber kosong' => ['sumber_data', ''],
            'periode kosong' => ['periode_pengumpulan', ' '],
            'aksi tidak dikenal' => ['aksi', 'tervalidasi'],
        ];
    }

    #[Group('KF-17')]
    #[DataProvider('invalidValues')]
    public function test_invalid_values_are_rejected(string $field, string $value): void
    {
        $this->save($this->owner, [$field => $value])->assertSessionHasErrors($field);

        $this->assertSame(0, EventEvaluation::count());
    }

    #[Group('KF-16')]
    public function test_organizer_can_only_fill_own_completed_published_event(): void
    {
        $stranger = Event::factory()->create()->organizer->user;
        $this->save($stranger)->assertForbidden();
        $this->get(route('evaluasi.edit', $this->event))->assertForbidden();
        $this->get(route('evaluasi.show', $this->event))->assertForbidden();
        $this->get(route('evaluasi.index'))->assertDontSee($this->event->nama_event);

        foreach (['draft', 'revisi', 'dibatalkan', 'diarsipkan'] as $status) {
            $this->event->update(['status_event' => $status]);
            $this->save($this->owner)->assertForbidden();
        }

        $this->event->update(['status_event' => 'terpublikasi', 'tanggal_selesai' => '2027-06-01']);
        $this->save($this->owner)->assertForbidden();
        $this->travelTo('2027-06-01 17:00:00');
        $this->save($this->owner)->assertSessionHasNoErrors();
        $this->assertSame(1, EventEvaluation::count());
    }

    #[Group('KF-16')]
    public function test_staff_can_fill_any_completed_event(): void
    {
        $this->event->update(['status_event' => 'diarsipkan']);
        $this->save($this->staff)->assertSessionHasNoErrors();
        $this->assertSame($this->staff->id_user, EventEvaluation::sole()->submitted_by);

        $this->event->update(['status_event' => 'terpublikasi']);
        $this->save($this->owner)->assertForbidden();
        $this->get(route('evaluasi.show', $this->event))->assertOk();

        $upcoming = Event::factory()->create(['status_event' => 'terpublikasi', 'tanggal_selesai' => '2027-07-01']);
        $this->switchTo($this->staff)->get(route('evaluasi.edit', $upcoming))->assertForbidden();
    }

    #[Group('KF-17')]
    public function test_staff_can_validate_own_evaluation_and_both_ids_are_audited(): void
    {
        $this->save($this->staff, ['aksi' => 'kirim'])->assertSessionHasNoErrors();
        $this->decide(['status_validasi' => 'revisi', 'catatan_validasi' => 'Periksa lagi.'])->assertSessionHasNoErrors();
        $this->save($this->staff, ['aksi' => 'kirim'])->assertSessionHasNoErrors();
        $this->decide(['status_validasi' => 'tervalidasi'])->assertSessionHasNoErrors();

        $staffId = $this->staff->id_user;
        $evaluation = EventEvaluation::sole();
        $this->assertSame([$staffId, $staffId], [$evaluation->submitted_by, $evaluation->validator_id]);

        [$returned, $validated] = AuditLog::orderBy('id_log')->get()->all();
        $this->assertSame(['RETURN_EVAL', $staffId], [$returned->aksi, $returned->data_sesudah['submitted_by']]);
        $this->assertSame(['VALIDATE_EVAL', $staffId], [$validated->aksi, $validated->id_user]);
        $this->assertNull($validated->data_sebelum['validator_id']);
        $this->assertSame([$staffId, $staffId], [$validated->data_sesudah['submitted_by'], $validated->data_sesudah['validator_id']]);
    }

    #[Group('KF-17')]
    public function test_validating_keeps_original_submitter(): void
    {
        $this->save($this->owner, ['aksi' => 'kirim']);
        $this->switchTo($this->staff);
        $this->decide(['status_validasi' => 'tervalidasi'])->assertSessionHasNoErrors();

        $expected = ['submitted_by' => $this->owner->id_user, 'validator_id' => $this->staff->id_user];
        $this->assertDatabaseHas('event_evaluations', $expected);
        $this->assertEquals($expected, array_intersect_key(AuditLog::sole()->data_sesudah, $expected));
    }

    #[Group('KF-17')]
    public function test_only_staff_can_validate(): void
    {
        EventEvaluation::factory()->create(['id_event' => $this->event->id_event, 'submitted_by' => $this->owner->id_user]);

        foreach ([$this->owner, $this->createUser('admin'), $this->createUser('kepala_dinas'), $this->createUser('masyarakat')] as $user) {
            $this->switchTo($user)->get(route('validasi.index'))->assertForbidden();
            $this->decide(['status_validasi' => 'tervalidasi'])->assertForbidden();
        }

        $this->switchTo($this->createUser('kepala_dinas'))->get(route('event.show', $this->event))->assertOk()->assertDontSee('Lihat data evaluasi');
        $this->assertSame('menunggu_validasi', EventEvaluation::sole()->status_validasi);
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function save(User $user, array $changes = []): TestResponse
    {
        return $this->switchTo($user)->put(route('evaluasi.update', $this->event), [
            ...array_fill_keys(array_keys(EventEvaluation::INDICATORS), ''),
            'sumber_data' => 'Survei pengunjung',
            'periode_pengumpulan' => '1-3 Mei 2027',
            'aksi' => 'draf',
            ...$changes,
        ]);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function decide(array $input): TestResponse
    {
        return $this->put(route('validasi.update', $this->event), $input);
    }
}
