<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPromotion;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-09')]
#[Group('KF-11')]
#[Group('KF-13')]
class StaffPermitPageTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2027-01-02 09:00', 'Asia/Jakarta'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function statusProvider(): array
    {
        return [
            'diajukan' => ['diajukan', 'Diajukan', 'bg-success-soft text-primary'],
            'verifikasi' => ['verifikasi', 'Sedang diverifikasi', 'bg-white text-primary inset-ring-2 inset-ring-primary'],
            'perlu revisi' => ['perlu_revisi', 'Perlu revisi', 'bg-accent text-ink'],
            'menunggu keputusan' => ['menunggu_keputusan', 'Menunggu keputusan', 'bg-primary-deep text-white'],
            'disetujui' => ['disetujui', 'Disetujui', 'bg-primary text-white'],
            'ditolak' => ['ditolak', 'Ditolak', 'bg-danger-soft text-danger-text'],
        ];
    }

    #[DataProvider('statusProvider')]
    public function test_status_badge_on_list_and_detail(string $status, string $label, string $colors): void
    {
        $permit = $this->permit(['status_izin' => $status]);
        $badge = "~<span class=\"[^\"]*{$colors}[^\"]*\">{$label}</span>~";

        $this->actingAs($this->createUser('staf_dinas'));
        $this->assertMatchesRegularExpression($badge, $this->get('/verifikasi-izin?tampilan=semua')->assertOk()->getContent());
        $this->assertMatchesRegularExpression($badge, $this->get(route('izin.show', $permit))->assertOk()->getContent());
    }

    public function test_detail_shows_header_links_and_verification_form_for_staff(): void
    {
        $permit = $this->permit(['nomor_pengajuan' => 'IZN-2027-0007', 'versi_pengajuan' => 2], ['nama_event' => 'Gelar <b>Karya</b> 2027']);
        $document = PermitDocument::factory()->create(['id_izin' => $permit->id_izin]);

        $this->actingAs($this->createUser('staf_dinas'))->get(route('izin.show', $permit))->assertOk()
            ->assertSee('IZN-2027-0007 · Versi 2 · Diajukan 2 Jan 2027')
            ->assertSee('1 sampai 31 Agustus 2027')
            ->assertSee('Gelar &lt;b&gt;Karya&lt;/b&gt; <em', false)
            ->assertSee(['Kembali ke antrean', 'Periksa setiap berkas', 'Catatan verifikasi untuk penyelenggara', 'diteruskan ke Kepala Dinas', 'dikembalikan ke penyelenggara'])
            ->assertSee([
                'href="'.route('verifikasi.index').'"', 'action="'.route('izin.verify', $permit).'"',
                "name=\"dokumen[{$document->id_dokumen}][status]\" value=\"valid\"", "name=\"dokumen[{$document->id_dokumen}][status]\" value=\"perlu_revisi\"",
                "name=\"dokumen[{$document->id_dokumen}][catatan]\"", 'name="catatan_verifikasi"',
                'href="'.route('dokumen.show', $document).'"', 'href="'.route('dokumen.download', $document).'"',
            ], false)
            ->assertDontSee('name="keputusan"', false);
    }

    public function test_department_head_sees_decision_form_with_confirmations(): void
    {
        $permit = $this->permit(['status_izin' => 'menunggu_keputusan']);
        $this->actingAs($this->createUser('kepala_dinas'));

        $this->get('/persetujuan-izin')->assertOk()->assertSee('Persetujuan <em', false)->assertSee($permit->nomor_pengajuan);
        $this->get(route('izin.show', $permit))->assertOk()
            ->assertSee(['action="'.route('izin.decide', $permit).'"', 'value="disetujui"', 'value="ditolak"', 'data-confirm="Tolak pengajuan', 'href="'.route('persetujuan.index').'"'], false)
            ->assertDontSee('Simpan verifikasi');
    }

    public function test_conflict_pill_and_location_calendar(): void
    {
        $permit = $this->permit();
        $event = $permit->event;
        $this->actingAs($this->createUser('staf_dinas'));

        $this->get(route('izin.show', $permit))->assertSee('Tidak ada bentrok jadwal')->assertSee('Tidak ada event lain di')
            ->assertSee('href="'.e(route('kalender.index', ['bulan' => '2027-08', 'lokasi' => $event->id_lokasi])).'"', false);

        $other = Event::factory()->create(['nama_event' => 'Pasar Seni', 'id_lokasi' => $event->id_lokasi, 'tanggal_mulai' => '2027-08-31', 'tanggal_selesai' => '2027-09-02']);

        foreach (['staf_dinas', 'kepala_dinas'] as $role) {
            $this->switchTo($this->createUser($role));
            $page = $this->get(route('izin.show', $permit))->assertDontSee('Tidak ada bentrok')->assertSee('Bentrok dengan Pasar Seni')->getContent();
            $this->assertMatchesRegularExpression('~<a href="[^"]*bulan=2027-08[^"]*" data-pill-bentrok~', $page);
        }

        $this->get(route('event.show', $other))->assertOk();
    }

    public function test_past_conflict_is_not_marked(): void
    {
        $permit = $this->permit([], ['tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '2027-01-20']);
        $other = Event::factory()->create(['id_lokasi' => $permit->event->id_lokasi, 'tanggal_mulai' => '2026-12-10', 'tanggal_selesai' => '2027-01-01']);
        $this->actingAs($this->createUser('staf_dinas'));

        $this->get('/verifikasi-izin')->assertSee($permit->nomor_pengajuan)->assertDontSee('Bentrok');
        $this->get(route('izin.show', $permit))->assertSee('Tidak ada bentrok jadwal')->assertDontSee('Bentrok dengan');

        $other->update(['tanggal_selesai' => '2027-01-02']);
        $this->get('/verifikasi-izin')->assertSee('Bentrok jadwal');
        $this->get(route('izin.show', $permit))->assertSee('Bentrok dengan')->assertSee('bulan=2027-01', false);
    }

    public function test_organizer_does_not_see_conflicts_or_the_internal_calendar(): void
    {
        $permit = $this->permit();
        $this->actingAs($permit->event->organizer->user);

        foreach ([0, 1] as $conflictCount) {
            Event::factory()->count($conflictCount)->create(['id_lokasi' => $permit->event->id_lokasi, 'tanggal_mulai' => '2027-08-01', 'tanggal_selesai' => '2027-08-02']);
            $this->get(route('izin.show', $permit))->assertOk()->assertSee('Riwayat')
                ->assertDontSee('entrok')->assertDontSee('Kalender lokasi')->assertDontSee(route('kalender.index'), false);
        }
    }

    public function test_timeline_uses_the_log_and_lists_remaining_steps(): void
    {
        $staff = $this->createUser('staf_dinas');
        $permit = $this->permit();
        $permit->transitionTo('perlu_revisi', $staff, 'Denah belum jelas.');
        $permit->transitionTo('diajukan', $permit->event->organizer->user);

        $this->actingAs($staff)->get(route('izin.show', $permit))->assertSeeInOrder([
            'Riwayat', 'Perlu revisi', '2 Jan 2027, 09.00 WIB', 'Denah belum jelas.', 'Diajukan kembali', 'Verifikasi staf Dinas', 'Sedang berjalan', 'Keputusan Kepala Dinas', 'Belum dimulai',
        ]);
    }

    public function test_timeline_falls_back_to_stored_dates_without_a_log(): void
    {
        $head = $this->createUser('kepala_dinas');
        $permit = $this->permit([
            'status_izin' => 'ditolak', 'verifikator_id' => $this->createUser('staf_dinas')->id_user, 'tanggal_verifikasi' => now()->addDay(),
            'pengambil_keputusan_id' => $head->id_user, 'tanggal_keputusan' => now()->addDays(2), 'alasan_keputusan' => 'Lokasi ditutup.',
        ]);

        $this->actingAs($head)->get(route('izin.show', $permit))
            ->assertSeeInOrder(['Riwayat', 'Diajukan', '2 Jan 2027', 'Diteruskan ke Kepala Dinas', '3 Jan 2027', 'Ditolak', '4 Jan 2027'])
            ->assertDontSee('Sedang berjalan');
    }

    public function test_verification_errors_appear_next_to_their_fields(): void
    {
        $permit = $this->permit();
        $document = PermitDocument::factory()->create(['id_izin' => $permit->id_izin]);
        $url = route('izin.show', $permit);

        $page = $this->actingAs($this->createUser('staf_dinas'))->followingRedirects()->from($url)
            ->put(route('izin.verify', $permit), ['dokumen' => [$document->id_dokumen => ['status' => 'perlu_revisi']]])
            ->assertOk()->getContent();

        $this->assertStringContainsString("id=\"dokumen[{$document->id_dokumen}][catatan]-error\"", $page);
        $this->assertMatchesRegularExpression('~id="catatan_verifikasi-error"[^>]*>Catatan verifikasi wajib diisi~', $page);
        $this->assertMatchesRegularExpression('~value="perlu_revisi" required\s+checked~', $page);
        $this->assertSame('diajukan', $permit->refresh()->status_izin);
    }

    public function test_promotion_list_shows_cards_with_status_and_poster(): void
    {
        Storage::fake('supabase_public');
        $live = Event::factory()->create(['status_event' => 'terpublikasi']);
        EventPromotion::factory()->live()->create(['id_event' => $live->id_event, 'poster_path' => 'poster/a.webp']);
        $withoutPromotion = Event::factory()->create(['status_event' => 'terpublikasi']);
        $withoutEither = Event::factory()->create();

        $this->actingAs($this->createUser('staf_dinas'))->get('/promosi-event')->assertOk()
            ->assertSee('Event terpublikasi atau yang sudah punya materi promosi')
            ->assertSee(['>Tayang<', '>Belum dibuat<', 'poster/a.webp', 'href="'.route('promosi.edit', $withoutPromotion).'"'], false)
            ->assertDontSee($withoutEither->nama_event);
    }

    public function test_promotion_form_shows_errors_and_portal_link_only_when_public(): void
    {
        $draft = Event::factory()->create();
        $published = Event::factory()->create(['status_event' => 'terpublikasi']);
        $this->actingAs($this->createUser('staf_dinas'));

        $this->get(route('promosi.edit', $published))->assertOk()->assertSee(['Lihat di portal', 'Belum ada poster.']);
        $this->get(route('promosi.edit', $draft))->assertOk()->assertDontSee('Lihat di portal');

        $this->followingRedirects()->from(route('promosi.edit', $draft))->put(route('promosi.update', $draft), ['status_publikasi' => 'tayang'])
            ->assertSee(['id="judul_promosi-error"', 'id="deskripsi_publik-error"', 'id="info_pelaksanaan-error"', 'id="status_publikasi-error"'], false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $eventAttributes
     */
    private function permit(array $attributes = [], array $eventAttributes = []): PermitApplication
    {
        $event = Event::factory()->create(['tanggal_mulai' => '2027-08-01', 'tanggal_selesai' => '2027-08-31', ...$eventAttributes]);

        return PermitApplication::factory()->create(['id_event' => $event->id_event, ...$attributes]);
    }
}
