<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Notification;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;
use Tests\UploadsRealFiles;

/**
 * Epik 3 PRD: US-08 s.d. US-12.
 */
class PermitTest extends AuthTestCase
{
    use UploadsRealFiles;

    private User $staff;

    private User $head;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = $this->createUser('staf_dinas');
        $this->head = $this->createUser('kepala_dinas');
    }

    /**
     * @param  array<string, mixed>  $documents
     */
    private function submit(Event $event, array $documents = []): TestResponse
    {
        return $this->switchTo($event->organizer->user)->post('/pengajuan-izin', ['id_event' => $event->id_event, 'dokumen' => [
            'proposal_kegiatan' => $this->upload(), 'surat_pengantar' => $this->upload(), 'denah_lokasi' => $this->upload(), ...$documents,
        ]]);
    }

    private function submittedPermit(): PermitApplication
    {
        $event = Event::factory()->create();
        $this->submit($event)->assertSessionHasNoErrors();

        return $event->permitApplications()->sole();
    }

    private function verify(PermitApplication $permit, ?string $typeToRevise = null, string $note = 'Tanda tangan belum ada.'): TestResponse
    {
        $results = $permit->load('documents')->currentDocuments()->mapWithKeys(fn (PermitDocument $document): array => [
            $document->id_dokumen => $document->jenis_dokumen === $typeToRevise
                ? ['status' => 'perlu_revisi', 'catatan' => $note]
                : ['status' => 'valid', 'catatan' => ''],
        ])->all();

        return $this->switchTo($this->staff)->put("/pengajuan-izin/{$permit->id_izin}/verifikasi", [
            'dokumen' => $results, 'catatan_verifikasi' => $typeToRevise === null ? '' : 'Mohon diperbaiki.',
        ]);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function decide(PermitApplication $permit, array $input): TestResponse
    {
        return $this->switchTo($this->head)->put("/pengajuan-izin/{$permit->id_izin}/keputusan", $input);
    }

    #[Group('KF-08')]
    #[TestDox('Setiap pengajuan mendapat nomor unik, berstatus diajukan, dan berkasnya di disk privat')]
    public function test_kf08_submission_gets_a_unique_number(): void
    {
        [$first, $second] = [$this->submittedPermit(), $this->submittedPermit()];

        $this->assertNotSame($first->nomor_pengajuan, $second->nomor_pengajuan);
        $this->assertSame('diajukan', $first->status_izin);
        $this->assertCount(3, $first->documents);
        Storage::disk('supabase_private')->assertExists($first->documents->pluck('path_file')->all());
        $this->assertSame([], Storage::disk('supabase_public')->allFiles());
    }

    #[Group('KF-08')]
    #[DataProvider('rejectedFiles')]
    #[TestDox('Berkas dengan tipe atau ukuran terlarang ditolak')]
    public function test_kf08_unsafe_file_is_rejected(string $name, string $content): void
    {
        $this->submit(Event::factory()->create(), ['denah_lokasi' => $this->upload($name, $content)])->assertSessionHasErrors('dokumen.denah_lokasi');

        $this->assertDatabaseCount('permit_applications', 0);
        $this->assertSame([], Storage::disk('supabase_private')->allFiles());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rejectedFiles(): array
    {
        return [
            'skrip berekstensi pdf' => ['denah.pdf', '<?php echo 1;'],
            'pdf berekstensi php' => ['denah.php', self::PDF],
            'html' => ['denah.html', '<html><script>alert(1)</script></html>'],
            'svg' => ['denah.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'],
            'lebih dari 5 MB' => ['denah.pdf', str_pad(self::PDF, 5 * 1024 * 1024 + 1)],
        ];
    }

    #[Group('KF-08')]
    #[TestDox('PDF, JPG, dan PNG diterima, termasuk tepat 5 MB')]
    public function test_kf08_permitted_files_are_accepted(): void
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(10, 10));
        $jpg = ob_get_clean();
        ob_start();
        imagepng(imagecreatetruecolor(10, 10));
        $png = ob_get_clean();

        $this->submit(Event::factory()->create(), [
            'proposal_kegiatan' => $this->upload('proposal.pdf', str_pad(self::PDF, 5 * 1024 * 1024)),
            'surat_pengantar' => $this->upload('surat.jpg', $jpg),
            'denah_lokasi' => $this->upload('denah.png', $png),
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['application/pdf', 'image/jpeg', 'image/png'], PermitDocument::pluck('mime_type')->all());
    }

    #[Group('KF-09')]
    #[TestDox('Satu dokumen perlu revisi mengembalikan pengajuan beserta catatannya')]
    public function test_kf09_one_rejected_document_returns_the_application(): void
    {
        $permit = $this->submittedPermit();

        $this->verify($permit, 'surat_pengantar', '')->assertSessionHasErrors();
        $this->assertSame('diajukan', $permit->refresh()->status_izin);

        $this->verify($permit, 'surat_pengantar')->assertSessionHasNoErrors();
        $this->assertSame('perlu_revisi', $permit->refresh()->status_izin);
        $this->assertSame(
            ['proposal_kegiatan' => 'valid', 'surat_pengantar' => 'perlu_revisi', 'denah_lokasi' => 'valid'],
            $permit->load('documents')->currentDocuments()->pluck('status_dokumen', 'jenis_dokumen')->all(),
        );
        $this->switchTo($permit->submitter)->get("/pengajuan-izin/{$permit->id_izin}")->assertSee('Tanda tangan belum ada.');
    }

    #[Group('KF-09')]
    #[TestDox('Pengajuan dengan semua dokumen valid diteruskan ke Kepala Dinas')]
    public function test_kf09_valid_documents_are_forwarded(): void
    {
        $permit = $this->submittedPermit();

        $this->verify($permit)->assertSessionHasNoErrors();

        $this->assertSame(['menunggu_keputusan', $this->staff->id_user], [$permit->refresh()->status_izin, $permit->verifikator_id]);
        $this->switchTo($this->head)->get('/persetujuan-izin')->assertSee($permit->nomor_pengajuan);
    }

    #[Group('KF-10')]
    #[TestDox('Unggah ulang menaikkan versi, berkas lama tetap tersimpan, dan kembali ke antrean')]
    public function test_kf10_resubmission_adds_a_version_and_keeps_the_old_file(): void
    {
        $permit = $this->submittedPermit();
        $this->verify($permit, 'surat_pengantar');

        $this->switchTo($permit->submitter)->post("/pengajuan-izin/{$permit->id_izin}/perbaikan", [
            'dokumen' => ['surat_pengantar' => $this->upload('surat-baru.pdf')],
        ])->assertSessionHasNoErrors();

        $versions = $permit->documents()->where('jenis_dokumen', 'surat_pengantar')->orderBy('versi_unggah')->get();
        $this->assertSame([1, 2], $versions->pluck('versi_unggah')->all());
        $this->assertCount(2, $versions->pluck('path_file')->unique());
        Storage::disk('supabase_private')->assertExists($versions->pluck('path_file')->all());
        $this->assertSame([1, 1], $permit->documents()->where('jenis_dokumen', '!=', 'surat_pengantar')->pluck('versi_unggah')->all());
        $this->assertSame(['diajukan', 2], [$permit->refresh()->status_izin, $permit->versi_pengajuan]);
        $this->switchTo($this->staff)->get('/verifikasi-izin')->assertSee($permit->nomor_pengajuan);
    }

    #[Group('KF-10')]
    #[TestDox('Catatan perbaikan opsional tersimpan di riwayat dan tampil di linimasa')]
    public function test_kf10_optional_note_is_shown_in_the_timeline(): void
    {
        $permit = $this->submittedPermit();
        $url = "/pengajuan-izin/{$permit->id_izin}";
        $this->verify($permit, 'surat_pengantar');
        $this->switchTo($permit->submitter)->get($url)->assertSee('Catatan perbaikan (opsional)');
        $input = ['dokumen' => ['surat_pengantar' => $this->upload()]];

        $this->post("{$url}/perbaikan", [...$input, 'catatan_perbaikan' => str_repeat('a', 2001)])->assertSessionHasErrors('catatan_perbaikan');
        $this->assertSame('perlu_revisi', $permit->refresh()->status_izin);

        $this->post("{$url}/perbaikan", ['dokumen' => ['surat_pengantar' => $this->upload()], 'catatan_perbaikan' => 'Surat sudah <b>ditandatangani</b>.'])
            ->assertSessionHasNoErrors();
        $history = $permit->histories()->get()->last();
        $this->assertSame(['diajukan', 'Surat sudah <b>ditandatangani</b>.'], [$history->status_sesudah, $history->catatan]);

        foreach ([$permit->submitter, $this->staff, $this->head] as $user) {
            $this->switchTo($user)->get($url)->assertOk()->assertSee('Surat sudah <b>ditandatangani</b>.');
        }
    }

    #[Group('KF-10')]
    #[TestDox('Perbaikan tanpa catatan tetap diterima')]
    public function test_kf10_note_may_be_empty(): void
    {
        $permit = $this->submittedPermit();
        $this->verify($permit, 'surat_pengantar');

        $this->switchTo($permit->submitter)->post("/pengajuan-izin/{$permit->id_izin}/perbaikan", [
            'dokumen' => ['surat_pengantar' => $this->upload()], 'catatan_perbaikan' => ' ',
        ])->assertSessionHasNoErrors();

        $this->assertNull($permit->histories()->get()->last()->catatan);
    }

    #[Group('KF-11')]
    #[DataProvider('undecidableStatuses')]
    #[TestDox('Izin hanya dapat diputus saat menunggu keputusan')]
    public function test_kf11_only_awaiting_permits_can_be_decided(string $status): void
    {
        $permit = PermitApplication::factory()->create(['status_izin' => $status]);

        $this->decide($permit, ['keputusan' => 'disetujui'])->assertForbidden();
        $this->decide($permit, ['keputusan' => 'ditolak', 'alasan_keputusan' => 'Alasan'])->assertForbidden();

        $this->assertSame($status, $permit->refresh()->status_izin);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function undecidableStatuses(): array
    {
        return array_map(fn (string $status): array => [$status], array_combine(
            $statuses = ['diajukan', 'verifikasi', 'perlu_revisi', 'disetujui', 'ditolak'], $statuses,
        ));
    }

    #[Group('KF-11')]
    #[Group('KF-20')]
    #[TestDox('Penolakan wajib beralasan; tanggal keputusan dari server dan tercatat di log audit')]
    public function test_kf11_rejection_requires_a_reason_and_is_audited(): void
    {
        $this->travelTo('2027-02-01 03:00:00');
        $permit = PermitApplication::factory()->create(['status_izin' => 'menunggu_keputusan']);

        $this->decide($permit, ['keputusan' => 'ditolak', 'alasan_keputusan' => ' '])->assertSessionHasErrors('alasan_keputusan');
        $this->assertSame('menunggu_keputusan', $permit->refresh()->status_izin);

        $this->decide($permit, ['keputusan' => 'ditolak', 'alasan_keputusan' => 'Lokasi tidak layak.', 'tanggal_keputusan' => '2020-01-01'])
            ->assertSessionHasNoErrors();
        $permit->refresh();
        $this->assertSame(
            ['ditolak', 'Lokasi tidak layak.', '2027-02-01 03:00:00', $this->head->id_user],
            [$permit->status_izin, $permit->alasan_keputusan, $permit->tanggal_keputusan->toDateTimeString(), $permit->pengambil_keputusan_id],
        );
        $log = AuditLog::sole();
        $this->assertSame(['REJECT_PERMIT', $this->head->id_user, (string) $permit->id_izin], [$log->aksi, $log->id_user, $log->record_id]);
    }

    #[Group('KF-12')]
    #[TestDox('Setiap perpindahan status membentuk satu riwayat dan notifikasi ke pihak terkait')]
    public function test_kf12_every_transition_creates_history_and_notifications(): void
    {
        $permit = $this->submittedPermit();
        $owner = $permit->submitter;
        $unread = fn (User $user): int => Notification::where('id_user', $user->id_user)->where('sudah_dibaca', false)->count();
        $this->assertSame([1, 0, 0], [$unread($this->staff), $unread($owner), $unread($this->head)]);

        $this->verify($permit, 'denah_lokasi');
        $this->assertSame([1, 1, 0], [$unread($this->staff), $unread($owner), $unread($this->head)]);

        $this->switchTo($owner)->post("/pengajuan-izin/{$permit->id_izin}/perbaikan", ['dokumen' => ['denah_lokasi' => $this->upload()]]);
        $this->verify($permit);
        $this->assertSame([2, 1, 1], [$unread($this->staff), $unread($owner), $unread($this->head)]);

        $this->decide($permit, ['keputusan' => 'disetujui']);
        $this->assertSame([3, 2, 1], [$unread($this->staff), $unread($owner), $unread($this->head)]);

        $this->assertSame([
            ['diajukan', $owner->id_user], ['perlu_revisi', $this->staff->id_user], ['diajukan', $owner->id_user],
            ['menunggu_keputusan', $this->staff->id_user], ['disetujui', $this->head->id_user],
        ], $permit->histories()->get()->map(fn ($history): array => [$history->status_sesudah, $history->changed_by])->all());

        foreach ([$owner, $this->staff, $this->head] as $user) {
            $this->switchTo($user)->get("/pengajuan-izin/{$permit->id_izin}")->assertOk()
                ->assertSee([$owner->nama_lengkap, $this->staff->nama_lengkap, $this->head->nama_lengkap, 'Mohon diperbaiki.']);
        }
    }
}
