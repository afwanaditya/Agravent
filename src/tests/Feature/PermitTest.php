<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

class PermitTest extends AuthTestCase
{
    private const PDF = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

    private Event $event;

    private User $owner;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('supabase_private');
        $this->event = Event::factory()->create();
        $this->owner = $this->event->organizer->user;
        $this->staff = $this->createUser('staf_dinas');
    }

    /**
     * Berkas sungguhan, karena UploadedFile::fake() menebak MIME dari nama berkas.
     */
    private function upload(string $name = 'berkas.pdf', string $content = self::PDF): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'izin');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, test: true);
    }

    /**
     * @param  array<string, UploadedFile|null>  $documents
     * @return array<string, mixed>
     */
    private function validInput(array $documents = []): array
    {
        return [
            'id_event' => $this->event->id_event,
            'dokumen' => array_filter([
                'proposal_kegiatan' => $this->upload('proposal.pdf'),
                'surat_pengantar' => $this->upload('surat.pdf'),
                'denah_lokasi' => $this->upload('denah.pdf'),
                ...$documents,
            ]),
        ];
    }

    private function submitPermit(): PermitApplication
    {
        $this->switchTo($this->owner)->post('/pengajuan-izin', $this->validInput())->assertSessionHasNoErrors();

        return PermitApplication::sole();
    }

    /**
     * @param  array<int, string>  $typesNeedingRevision
     * @return array<string, mixed>
     */
    private function verificationInput(PermitApplication $permit, array $typesNeedingRevision = []): array
    {
        $results = [];

        foreach ($permit->load('documents')->currentDocuments() as $document) {
            $needsRevision = in_array($document->jenis_dokumen, $typesNeedingRevision, true);
            $results[$document->id_dokumen] = $needsRevision
                ? ['status' => 'perlu_revisi', 'catatan' => 'Belum ditandatangani.']
                : ['status' => 'valid', 'catatan' => ''];
        }

        return ['dokumen' => $results, 'catatan_verifikasi' => $typesNeedingRevision === [] ? '' : 'Mohon perbaiki.'];
    }

    #[Group('KF-08')]
    public function test_submission_stores_private_files_number_and_history(): void
    {
        $this->travelTo('2027-01-15 10:00');

        $this->actingAs($this->owner)->get('/pengajuan-izin/tambah')->assertOk()->assertSee($this->event->nama_event);
        $this->post('/pengajuan-izin', $this->validInput(['proposal_kegiatan' => $this->upload('../a<b>"Proposal; final".PDF')]))
            ->assertSessionHasNoErrors();

        $permit = PermitApplication::sole();
        $this->assertSame(['IZN-2027-0001', 'diajukan', 1], [$permit->nomor_pengajuan, $permit->status_izin, $permit->versi_pengajuan]);
        $this->assertCount(3, $permit->documents);
        $this->assertDatabaseHas('permit_status_histories', [
            'id_izin' => $permit->id_izin, 'status_sebelum' => null, 'status_sesudah' => 'diajukan', 'changed_by' => $this->owner->id_user,
        ]);

        $proposal = $permit->documents->firstWhere('jenis_dokumen', 'proposal_kegiatan');
        $this->assertMatchesRegularExpression('/^[\pL\pN ._()-]+\.pdf$/u', $proposal->nama_file);
        $this->assertStringContainsString('Proposal', $proposal->nama_file);
        $this->assertStringNotContainsString('Proposal', $proposal->path_file);
        $this->assertSame('application/pdf', $proposal->mime_type);
        Storage::disk('supabase_private')->assertExists($proposal->path_file);
        $this->get("/pengajuan-izin/{$permit->id_izin}")->assertOk()->assertSee('IZN-2027-0001');
    }

    #[Group('KF-08')]
    public function test_numbers_are_sequential_per_year(): void
    {
        PermitApplication::factory()->create(['nomor_pengajuan' => 'IZN-2026-0041']);

        $this->travelTo('2026-12-31 10:00');
        $this->assertSame('IZN-2026-0042', PermitApplication::nextNumber());

        // 1 Januari pukul 00:30 WIB masih 31 Desember dalam UTC.
        $this->travelTo('2026-12-31 17:30');
        $this->assertSame('IZN-2027-0001', PermitApplication::nextNumber());
    }

    #[Group('KF-08')]
    #[DataProvider('invalidFileProvider')]
    public function test_invalid_file_is_rejected(string $name, string $content, string $message): void
    {
        $this->actingAs($this->owner)
            ->post('/pengajuan-izin', $this->validInput(['denah_lokasi' => $this->upload($name, $content)]))
            ->assertSessionHasErrors(['dokumen.denah_lokasi' => $message]);

        $this->assertDatabaseCount('permit_applications', 0);
        $this->assertSame([], Storage::disk('supabase_private')->allFiles());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidFileProvider(): array
    {
        $typeMessage = 'Denah Lokasi harus berupa berkas PDF, JPG, atau PNG.';

        return [
            'php menyamar sebagai pdf' => ['denah.pdf', '<?php echo 1;', $typeMessage],
            'isi pdf dengan ekstensi php' => ['denah.php', self::PDF, $typeMessage],
            'teks biasa' => ['denah.txt', 'halo', $typeMessage],
            'lebih dari 5 MB' => ['denah.pdf', self::PDF.str_repeat('a', 5 * 1024 * 1024), 'Ukuran Denah Lokasi maksimal 5 MB.'],
        ];
    }

    #[Group('KF-08')]
    public function test_images_are_accepted_and_required_documents_are_enforced(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->actingAs($this->owner);

        $this->post('/pengajuan-izin', ['id_event' => $this->event->id_event])->assertSessionHasErrors([
            'dokumen.proposal_kegiatan' => 'Proposal Kegiatan wajib diunggah.',
            'dokumen.surat_pengantar' => 'Surat Pengantar wajib diunggah.',
            'dokumen.denah_lokasi' => 'Denah Lokasi wajib diunggah.',
        ])->assertSessionDoesntHaveErrors('dokumen.dokumen_lain');
        $this->post('/pengajuan-izin', $this->validInput(['dokumen_lain' => $this->upload('foto.png', $png)]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('permit_documents', ['jenis_dokumen' => 'dokumen_lain', 'mime_type' => 'image/png']);
    }

    #[Group('KF-08')]
    public function test_only_own_eligible_events_can_be_submitted(): void
    {
        $otherEvent = Event::factory()->create();
        $cancelledEvent = Event::factory()->create(['id_penyelenggara' => $this->event->id_penyelenggara, 'status_event' => 'dibatalkan']);
        $permit = $this->submitPermit();

        foreach ([$otherEvent, $cancelledEvent, $this->event] as $event) {
            $this->post('/pengajuan-izin', [...$this->validInput(), 'id_event' => $event->id_event])->assertSessionHasErrors('id_event');
        }
        $this->assertDatabaseCount('permit_applications', 1);

        $permit->update(['status_izin' => 'ditolak']);
        $this->post('/pengajuan-izin', $this->validInput())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('permit_applications', 2);
    }

    #[Group('KF-08')]
    public function test_only_authorized_users_can_view_and_download_documents(): void
    {
        $permit = $this->submitPermit();
        $document = $permit->documents->first();
        $urls = ["/pengajuan-izin/{$permit->id_izin}", "/dokumen-izin/{$document->id_dokumen}", "/dokumen-izin/{$document->id_dokumen}/unduh"];

        foreach ([$this->owner, $this->staff, $this->createUser('kepala_dinas')] as $user) {
            $this->switchTo($user);
            $this->get($urls[0])->assertOk();
            $this->get($urls[1])->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
            $download = $this->get($urls[2])->assertOk()->assertDownload($document->nama_file);
            $this->assertSame(self::PDF, $download->streamedContent());
        }

        $otherOwner = Event::factory()->create()->organizer->user;

        foreach ([$otherOwner, $this->createUser('admin'), $this->createUser('masyarakat')] as $user) {
            $this->switchTo($user);

            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
        }

        $this->switchTo($otherOwner)->get('/pengajuan-izin')->assertOk()->assertDontSee($permit->nomor_pengajuan);
    }

    #[Group('KF-08')]
    public function test_guest_cannot_download_documents(): void
    {
        $document = PermitDocument::factory()->create();

        $this->get("/dokumen-izin/{$document->id_dokumen}/unduh")->assertRedirect('/login');
    }

    #[Group('KF-09')]
    #[Group('KF-10')]
    public function test_full_revision_flow(): void
    {
        $permit = $this->submitPermit();
        $url = "/pengajuan-izin/{$permit->id_izin}";
        $firstSurat = $permit->documents->firstWhere('jenis_dokumen', 'surat_pengantar');

        $this->switchTo($this->staff)->get('/verifikasi-izin')->assertSee($permit->nomor_pengajuan);
        $this->get($url)->assertSee('Simpan verifikasi');
        $this->put("{$url}/verifikasi", $this->verificationInput($permit, ['surat_pengantar']))->assertSessionHasNoErrors();

        $permit->refresh();
        $this->assertSame(['perlu_revisi', 'Mohon perbaiki.', $this->staff->id_user], [$permit->status_izin, $permit->catatan_verifikasi, $permit->verifikator_id]);
        $this->assertNotNull($permit->tanggal_verifikasi);
        $this->get('/verifikasi-izin')->assertDontSee('<a href="'.url($url), false);

        $this->switchTo($this->owner)->get($url)->assertSee(['Mohon perbaiki.', 'Belum ditandatangani.', 'Berkas baru Surat Pengantar'])
            ->assertDontSee('Berkas baru Proposal Kegiatan');
        $this->post("{$url}/perbaikan")->assertSessionHasErrors(['dokumen.surat_pengantar' => 'Surat Pengantar wajib diunggah.']);
        $this->post("{$url}/perbaikan", ['dokumen' => [
            'surat_pengantar' => $this->upload('surat-baru.pdf'),
            'proposal_kegiatan' => $this->upload('diabaikan.pdf'),
        ]])->assertSessionHasNoErrors();

        $permit->refresh();
        $this->assertSame(['diajukan', 2], [$permit->status_izin, $permit->versi_pengajuan]);
        $this->assertCount(4, $permit->documents);
        $newSurat = $permit->currentDocuments()->firstWhere('jenis_dokumen', 'surat_pengantar');
        $this->assertSame([2, 'menunggu', 'surat-baru.pdf'], [$newSurat->versi_unggah, $newSurat->status_dokumen, $newSurat->nama_file]);
        $this->assertSame(['perlu_revisi', $firstSurat->path_file], [$firstSurat->refresh()->status_dokumen, $firstSurat->path_file]);
        Storage::disk('supabase_private')->assertExists([$firstSurat->path_file, $newSurat->path_file]);

        $this->switchTo($this->staff)->put("{$url}/verifikasi", $this->verificationInput($permit))->assertSessionHasNoErrors();
        $this->assertSame('menunggu_keputusan', $permit->refresh()->status_izin);
        $this->assertSame([
            [null, 'diajukan', $this->owner->id_user, null],
            ['diajukan', 'perlu_revisi', $this->staff->id_user, 'Mohon perbaiki.'],
            ['perlu_revisi', 'diajukan', $this->owner->id_user, null],
            ['diajukan', 'menunggu_keputusan', $this->staff->id_user, null],
        ], $permit->histories->map(fn ($history) => [$history->status_sebelum, $history->status_sesudah, $history->changed_by, $history->catatan])->all());
    }

    #[Group('KF-09')]
    public function test_verification_requires_result_and_notes(): void
    {
        $permit = $this->submitPermit();
        $url = "/pengajuan-izin/{$permit->id_izin}/verifikasi";
        $input = $this->verificationInput($permit, ['denah_lokasi']);
        $documentId = $permit->documents->firstWhere('jenis_dokumen', 'denah_lokasi')->id_dokumen;
        $input['dokumen'][$documentId]['catatan'] = '';
        $input['catatan_verifikasi'] = '';
        $this->switchTo($this->staff);

        $this->put($url, [])->assertSessionHasErrors(["dokumen.{$documentId}.status" => 'Pilih hasil pemeriksaan Denah Lokasi.']);
        $this->put($url, $input)->assertSessionHasErrors([
            "dokumen.{$documentId}.catatan" => 'Catatan Denah Lokasi wajib diisi karena dokumen perlu revisi.',
            'catatan_verifikasi' => 'Catatan verifikasi wajib diisi karena ada dokumen yang perlu revisi.',
        ]);
        $this->assertSame('diajukan', $permit->refresh()->status_izin);
    }

    #[Group('KF-09')]
    #[Group('KF-10')]
    public function test_actions_are_forbidden_outside_role_owner_or_status(): void
    {
        $permit = $this->submitPermit();
        $url = "/pengajuan-izin/{$permit->id_izin}";

        $this->post("{$url}/perbaikan")->assertForbidden();
        $this->put("{$url}/verifikasi", $this->verificationInput($permit))->assertForbidden();
        $this->get('/verifikasi-izin')->assertForbidden();

        $this->switchTo($this->createUser('kepala_dinas'))->put("{$url}/verifikasi", $this->verificationInput($permit))->assertForbidden();

        $permit->update(['status_izin' => 'perlu_revisi']);
        $this->switchTo($this->staff)->put("{$url}/verifikasi", $this->verificationInput($permit))->assertForbidden();
        $this->post("{$url}/perbaikan")->assertForbidden();
        $this->get('/pengajuan-izin')->assertForbidden();
        $this->switchTo(Event::factory()->create()->organizer->user)->post("{$url}/perbaikan")->assertForbidden();
    }

    #[Group('KF-05')]
    #[DataProvider('eventLockProvider')]
    public function test_permit_status_locks_event_editing_for_organizer_only(string $permitStatus, bool $isLocked): void
    {
        PermitApplication::factory()->create([
            'id_event' => $this->event->id_event, 'nomor_pengajuan' => 'IZN-2027-0009', 'status_izin' => $permitStatus,
        ]);
        $url = "/kelola-event/{$this->event->id_event}";
        $input = [
            ...$this->event->only(['deskripsi', 'id_kategori', 'id_lokasi', 'waktu_mulai', 'waktu_selesai', 'penanggung_jawab']),
            'tanggal_mulai' => '2027-05-01',
            'tanggal_selesai' => '2027-05-03',
        ];
        $reason = 'Event tidak dapat diedit karena pengajuan izin IZN-2027-0009';
        $this->actingAs($this->owner);

        if ($isLocked) {
            $this->get($url)->assertOk()->assertSee($reason)->assertDontSee('Edit event');
            $this->get('/kelola-event')->assertOk()->assertDontSee("{$url}/edit");
            $this->get("{$url}/edit")->assertForbidden()->assertSee($reason);
            $this->put($url, [...$input, 'nama_event' => 'Diubah Pemilik'])->assertForbidden();
            $this->assertNotSame('Diubah Pemilik', $this->event->refresh()->nama_event);
        } else {
            $this->get($url)->assertDontSee($reason)->assertSee('Edit event');
            $this->get("{$url}/edit")->assertOk();
            $this->put($url, [...$input, 'nama_event' => 'Diubah Pemilik'])->assertSessionHasNoErrors();
            $this->assertSame('Diubah Pemilik', $this->event->refresh()->nama_event);
        }

        $this->switchTo($this->staff)->get("{$url}/edit")->assertOk();
        $this->put($url, [...$input, 'nama_event' => 'Diubah Staf'])->assertSessionHasNoErrors();
        $this->assertSame('Diubah Staf', $this->event->refresh()->nama_event);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function eventLockProvider(): array
    {
        return [
            'diajukan' => ['diajukan', true],
            'verifikasi' => ['verifikasi', true],
            'menunggu keputusan' => ['menunggu_keputusan', true],
            'disetujui' => ['disetujui', true],
            'perlu revisi' => ['perlu_revisi', false],
            'ditolak' => ['ditolak', false],
        ];
    }

    #[Group('KF-08')]
    public function test_permit_form_contains_summary_of_each_eligible_event(): void
    {
        $otherEvent = Event::factory()->create();

        $this->actingAs($this->owner)->get('/pengajuan-izin/tambah')
            ->assertSee("data-event-summary=\"{$this->event->id_event}\"", false)
            ->assertDontSee("data-event-summary=\"{$otherEvent->id_event}\"", false)
            ->assertSee([
                $this->event->nama_event, '01/05/2027 s.d. 03/05/2027', '09:00 s.d. 17:00 WIB',
                $this->event->location->nama_lokasi, $this->event->category->nama_kategori, $this->event->organizer->nama_organisasi,
            ]);
    }

    #[Group('KF-09')]
    public function test_staff_and_department_head_see_event_summary_and_conflicts(): void
    {
        $conflict = Event::factory()->create(['id_lokasi' => $this->event->id_lokasi]);
        $permit = PermitApplication::factory()->create(['id_event' => $this->event->id_event]);
        $detailUrl = "/pengajuan-izin/{$permit->id_izin}";
        $conflictLink = 'href="'.route('event.show', $conflict).'"';
        $summary = [
            $this->event->nama_event, $this->event->location->nama_lokasi, $this->event->category->nama_kategori,
            $this->event->organizer->nama_organisasi, '01/05/2027', '03/05/2027', '09:00 s.d. 17:00',
        ];
        $queues = ['staf_dinas' => ['/verifikasi-izin', 'diajukan'], 'kepala_dinas' => ['/persetujuan-izin', 'menunggu_keputusan']];

        foreach ($queues as $role => [$queueUrl, $status]) {
            $permit->update(['status_izin' => $status]);
            $this->switchTo($this->createUser($role));

            $this->get($queueUrl)->assertSee(['Tanggal event', ...$summary])->assertSee($conflictLink, false);
            $this->get($detailUrl)->assertSee(['Ringkasan event', 'Bentrok dengan 1 event lain', ...$summary])->assertSee($conflictLink, false);
        }

        $this->switchTo($this->owner)->get($detailUrl)->assertSee($summary)->assertDontSee('Bentrok')->assertDontSee($conflict->nama_event);

        $conflict->update(['status_event' => 'dibatalkan']);
        $permit->update(['status_izin' => 'diajukan']);
        $this->switchTo($this->staff)->get('/verifikasi-izin')->assertSee($summary)->assertDontSee('Bentrok');
        $this->get($detailUrl)->assertDontSee('Bentrok');
    }
}
