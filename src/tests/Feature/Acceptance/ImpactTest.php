<?php

namespace Tests\Feature\Acceptance;

use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View as ViewInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;

/**
 * Epik 5 PRD: US-16 s.d. US-19.
 */
class ImpactTest extends AuthTestCase
{
    private User $staff;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-06-01 03:00:00');
        $this->staff = $this->createUser('staf_dinas');
        $this->event = Event::factory()->create(['status_event' => 'terpublikasi']);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function save(array $input = [], ?User $user = null): TestResponse
    {
        return $this->switchTo($user ?? $this->event->organizer->user)->put("/kelola-event/{$this->event->id_event}/evaluasi", [
            'sumber_data' => 'Survei', 'periode_pengumpulan' => '1-3 Mei 2027', 'aksi' => 'kirim', ...$input,
        ]);
    }

    /**
     * @param  array<string, int|float|string|null>  $attributes
     */
    private function evaluated(string $name, array $attributes, string $status = 'tervalidasi'): EventEvaluation
    {
        return EventEvaluation::factory()
            ->for(Event::factory()->create(['nama_event' => $name, 'status_event' => 'terpublikasi']))
            ->create(['status_validasi' => $status, 'validated_at' => $status === 'tervalidasi' ? now() : null, ...$attributes]);
    }

    #[Group('KF-16')]
    #[TestDox('Empat indikator tersimpan dengan satuan baku dan menunggu validasi')]
    public function test_kf16_indicators_are_stored_with_units(): void
    {
        $this->save([
            'pengunjung_domestik' => '1200', 'pengunjung_mancanegara' => '300', 'rata_lama_tinggal_hari' => '2.5',
            'rata_pengeluaran_rupiah' => '350000', 'persen_persepsi_positif' => '87.5', 'jumlah_responden' => '100',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['menunggu_validasi', 1500], [EventEvaluation::sole()->status_validasi, EventEvaluation::sole()->total_pengunjung]);
        $this->get("/kelola-event/{$this->event->id_event}/evaluasi")
            ->assertSee(['1.500 orang', '2,5 hari', 'Rp 350.000', '87,5%', 'Survei', '1-3 Mei 2027', '100 orang']);
    }

    #[Group('KF-16')]
    #[TestDox('Sumber dan periode wajib diisi, jumlah responden opsional')]
    public function test_kf16_source_and_period_are_required(): void
    {
        $this->save(['sumber_data' => '', 'periode_pengumpulan' => ''])->assertSessionHasErrors(['sumber_data', 'periode_pengumpulan']);
        $this->save()->assertSessionHasNoErrors();

        $this->assertNull(EventEvaluation::sole()->jumlah_responden);
    }

    #[Group('KF-16')]
    #[TestDox('Penyelenggara hanya mengisi evaluasi event miliknya yang sudah terlaksana')]
    public function test_kf16_only_own_completed_events(): void
    {
        $this->save(user: Event::factory()->create()->organizer->user)->assertForbidden();
        $this->event->update(['tanggal_selesai' => '2027-06-10']);
        $this->save()->assertForbidden();

        $this->assertDatabaseCount('event_evaluations', 0);
    }

    #[Group('KF-17')]
    #[DataProvider('outOfRangeValues')]
    #[TestDox('Nilai di luar rentang logis ditolak')]
    public function test_kf17_out_of_range_values_are_rejected(string $field, string $value): void
    {
        $this->save([$field => $value])->assertSessionHasErrors($field);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function outOfRangeValues(): array
    {
        return [
            'pengunjung negatif' => ['pengunjung_domestik', '-1'],
            'lama tinggal negatif' => ['rata_lama_tinggal_hari', '-1'],
            'pengeluaran negatif' => ['rata_pengeluaran_rupiah', '-1'],
            'persepsi di atas 100' => ['persen_persepsi_positif', '101'],
            'persepsi negatif' => ['persen_persepsi_positif', '-1'],
        ];
    }

    #[Group('KF-17')]
    #[TestDox('Nilai kosong disimpan NULL ("Belum Tersedia"), nilai nol tetap 0')]
    public function test_kf17_empty_is_null_and_zero_stays_zero(): void
    {
        $this->save(['pengunjung_domestik' => '0', 'rata_lama_tinggal_hari' => ''])->assertSessionHasNoErrors();

        $row = DB::table('event_evaluations')->sole();
        $this->assertSame([0, null, null], [$row->pengunjung_domestik, $row->rata_lama_tinggal_hari, $row->persen_persepsi_positif]);
        $this->get("/kelola-event/{$this->event->id_event}/evaluasi")->assertSee('0 orang')->assertSee('Belum Tersedia');
    }

    #[Group('KF-17')]
    #[TestDox('Data bermasalah dikembalikan dengan catatan, lalu dapat divalidasi setelah diperbaiki')]
    public function test_kf17_data_can_be_returned_and_then_validated(): void
    {
        $url = "/kelola-event/{$this->event->id_event}/evaluasi/validasi";
        $this->save();
        $this->switchTo($this->staff);

        $this->put($url, ['status_validasi' => 'revisi'])->assertSessionHasErrors('catatan_validasi');
        $this->put($url, ['status_validasi' => 'revisi', 'catatan_validasi' => 'Isi responden.'])->assertSessionHasNoErrors();
        $this->assertSame('revisi', EventEvaluation::sole()->status_validasi);

        $this->save(['jumlah_responden' => '40'])->assertSessionHasNoErrors();
        $this->switchTo($this->staff)->put($url, ['status_validasi' => 'tervalidasi'])->assertSessionHasNoErrors();
        $this->assertSame(['tervalidasi', $this->staff->id_user], [EventEvaluation::sole()->status_validasi, EventEvaluation::sole()->validator_id]);
    }

    #[Group('KF-18')]
    #[TestDox('NULL tidak ikut dihitung dalam rata-rata, sedangkan 0 ikut dihitung')]
    public function test_kf18_null_is_not_counted_as_zero(): void
    {
        $this->evaluated('Event A', ['persen_persepsi_positif' => 80, 'rata_lama_tinggal_hari' => 4]);
        $this->evaluated('Event B', ['persen_persepsi_positif' => null, 'rata_lama_tinggal_hari' => 0]);

        $page = $this->actingAs($this->createUser('kepala_dinas'))->get('/laporan-dampak')->assertOk()->assertSee('Belum Tersedia');

        $summary = $page->viewData('summary');
        $this->assertEquals(['value' => 80, 'missing' => 1], $summary['persen_persepsi_positif']);
        $this->assertEquals(['value' => 2, 'missing' => 0], $summary['rata_lama_tinggal_hari']);
        $this->assertNull($summary['total_pengunjung']['value']);
    }

    #[Group('KF-18')]
    #[TestDox('Hanya data tervalidasi yang masuk dashboard, lengkap dengan satuan')]
    public function test_kf18_only_validated_data_is_used(): void
    {
        $this->evaluated('Event Sah', ['total_pengunjung' => 1500, 'rata_pengeluaran_rupiah' => 250000]);

        foreach (['draft', 'menunggu_validasi', 'revisi'] as $status) {
            $this->evaluated("Event {$status}", ['total_pengunjung' => 9999], $status);
        }

        $page = $this->actingAs($this->staff)->get('/laporan-dampak')->assertOk()->assertSee(['Event Sah', '1.500 orang', 'Rp 250.000']);
        $page->assertDontSee('Event menunggu_validasi')->assertDontSee('Event draft')->assertDontSee('Event revisi');
        $this->assertEquals(1500, $page->viewData('summary')['total_pengunjung']['value']);
    }

    #[Group('KF-19')]
    #[TestDox('PDF dan CSV mengikuti filter aktif; PDF memuat kop, periode, ringkasan; CSV UTF-8')]
    public function test_kf19_exports_follow_the_active_filter(): void
    {
        $chosen = $this->evaluated('Festival Kopi – Édisi 1', ['total_pengunjung' => 1500]);
        $this->evaluated('Pentas Lain', ['total_pengunjung' => 700]);
        $query = '?kategori='.$chosen->event->id_kategori.'&dari=2027-05-01&sampai=2027-05-31';
        $report = [];
        View::composer('laporan.pdf', function (ViewInstance $view) use (&$report): void {
            $report = $view->getData();
        });
        $this->actingAs($this->createUser('kepala_dinas'));

        $pdf = $this->get("/laporan-dampak/pdf{$query}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertSame(['Festival Kopi – Édisi 1'], $report['evaluations']->pluck('event.nama_event')->all());
        $html = view('laporan.pdf', $report)->render();
        $this->assertStringContainsString('Dinas Pariwisata Kota Yogyakarta', $html);
        $this->assertStringContainsString('1 Mei 2027 s.d. 31 Mei 2027', $html);
        $this->assertStringContainsString('Ringkasan statistik', $html);

        $csv = $this->get("/laporan-dampak/csv{$query}")->assertOk()->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $this->assertTrue(mb_check_encoding($csv, 'UTF-8'));
        $this->assertStringContainsString('Festival Kopi – Édisi 1', $csv);
        $this->assertStringNotContainsString('Pentas Lain', $csv);
    }
}
