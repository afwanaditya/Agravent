<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventEvaluation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

class ImpactReportTest extends AuthTestCase
{
    private User $head;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-27 03:00:00');
        $this->head = $this->createUser('kepala_dinas');
    }

    #[Group('KF-18')]
    #[Group('KF-19')]
    #[DataProvider('reportRoutes')]
    public function test_only_head_and_staff_can_open_report(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));

        foreach (['penyelenggara', 'admin', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role))->get(route($route))->assertForbidden();
        }

        foreach (['kepala_dinas', 'staf_dinas'] as $role) {
            $this->switchTo($this->createUser($role))->get(route($route))->assertOk();
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reportRoutes(): array
    {
        return ['dashboard' => ['laporan.index'], 'pdf' => ['laporan.pdf'], 'csv' => ['laporan.csv']];
    }

    #[Group('KF-18')]
    public function test_null_values_are_excluded_from_averages_but_zero_is_counted(): void
    {
        $this->evaluate('Event A', ['total_pengunjung' => 1000, 'rata_lama_tinggal_hari' => 2, 'rata_pengeluaran_rupiah' => 1000000, 'persen_persepsi_positif' => 80]);
        $this->evaluate('Event B', ['total_pengunjung' => 0, 'rata_lama_tinggal_hari' => 0, 'rata_pengeluaran_rupiah' => 2000000]);
        $this->evaluate('Event C', ['rata_lama_tinggal_hari' => 4]);

        $response = $this->report()->assertOk()
            ->assertSee('Belum Tersedia')
            ->assertSee('1 dari 3 event belum tersedia')
            ->assertSee('2 dari 3 event belum tersedia');

        $this->assertEquals([
            'total_pengunjung' => ['value' => 1000, 'missing' => 1],
            'rata_lama_tinggal_hari' => ['value' => 2, 'missing' => 0],
            'rata_pengeluaran_rupiah' => ['value' => 1500000, 'missing' => 1],
            'persen_persepsi_positif' => ['value' => 80, 'missing' => 2],
        ], $response->viewData('summary'));

        $stays = collect($response->viewData('charts')['rata_pengeluaran_rupiah'])->pluck('value', 'event');
        $this->assertNull($stays['Event C']);
        $this->assertSame(0.0, collect($response->viewData('charts')['total_pengunjung'])->pluck('value', 'event')['Event B']);
    }

    #[Group('KF-18')]
    public function test_indicator_without_any_data_is_shown_as_unavailable(): void
    {
        $this->evaluate('Event A', []);

        $summary = $this->report()->assertOk()->viewData('summary');

        $this->assertSame([['value' => null, 'missing' => 1]], array_values(array_unique($summary, SORT_REGULAR)));
    }

    #[Group('KF-18')]
    public function test_only_latest_validated_evaluation_per_event_is_used(): void
    {
        $event = $this->evaluate('Event A', ['total_pengunjung' => 200, 'validated_at' => '2026-12-02 00:00:00'])->event;
        EventEvaluation::factory()->for($event)->create(['total_pengunjung' => 100, 'status_validasi' => 'tervalidasi', 'validated_at' => '2026-12-01 00:00:00']);
        EventEvaluation::factory()->for($event)->create(['total_pengunjung' => 999]);

        foreach (['draft', 'menunggu_validasi', 'revisi'] as $status) {
            $this->evaluate("Event {$status}", ['total_pengunjung' => 5000, 'status_validasi' => $status]);
        }

        $response = $this->report()->assertOk()->assertDontSee('Event draft')->assertDontSee('Event revisi');
        $this->assertSame([200], $response->viewData('evaluations')->pluck('total_pengunjung')->all());
    }

    #[Group('KF-18')]
    #[Group('KF-19')]
    public function test_filters_apply_to_dashboard_and_csv(): void
    {
        $category = EventCategory::factory()->create();
        $march = $this->evaluate('Event Maret', [], ['tanggal_mulai' => '2026-03-30', 'tanggal_selesai' => '2026-04-02', 'id_kategori' => $category->id_kategori]);
        $may = $this->evaluate('Event Mei', [], ['tanggal_mulai' => '2026-05-01', 'tanggal_selesai' => '2026-05-02']);
        $july = $this->evaluate('Event Juli', [], ['tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-07-02', 'id_kategori' => $category->id_kategori]);

        $cases = [
            [[], ['Event Juli', 'Event Mei', 'Event Maret']],
            [['dari' => '2026-04-02', 'sampai' => '2026-05-01'], ['Event Mei', 'Event Maret']],
            [['dari' => '2026-05-01', 'sampai' => '2026-04-02'], ['Event Mei', 'Event Maret']],
            [['dari' => '2026-04-03'], ['Event Juli', 'Event Mei']],
            [['kategori' => (string) $category->id_kategori], ['Event Juli', 'Event Maret']],
            [['event' => [(string) $march->id_event, (string) $july->id_event]], ['Event Juli', 'Event Maret']],
            [['event' => [(string) $may->id_event], 'kategori' => (string) $category->id_kategori], []],
            [['dari' => 'x', 'sampai' => ['y'], 'kategori' => '999', 'event' => [['z'], 'abc']], ['Event Juli', 'Event Mei', 'Event Maret']],
        ];

        foreach ($cases as [$filters, $expected]) {
            $names = $this->report($filters)->assertOk()->viewData('evaluations')->pluck('event.nama_event')->all();
            $this->assertSame($expected, $names);
            $this->assertSame($expected, array_column($this->csvRows($filters), 0));
        }

        $this->report(['event' => [(string) $may->id_event], 'kategori' => (string) $category->id_kategori])
            ->assertSee('1 event yang dipilih tidak ditampilkan');
        $this->report(['dari' => '2026-04-03'])->assertSee(route('laporan.pdf', ['dari' => '2026-04-03']));
    }

    #[Group('KF-19')]
    public function test_csv_is_readable_by_excel_and_leaves_missing_values_empty(): void
    {
        $this->evaluate('=HYPERLINK("x")', ['total_pengunjung' => 12500, 'rata_lama_tinggal_hari' => 2.5, 'persen_persepsi_positif' => 0, 'sumber_data' => 'Survei; "café"']);

        $response = $this->switchTo($this->head)->get(route('laporan.csv'))->assertOk()
            ->assertDownload('laporan-dampak-event-2026-12-27.csv');
        $this->assertStringStartsWith("\xEF\xBB\xBF", $response->streamedContent());

        $row = $this->csvRows()[0];
        $this->assertCount(14, $row);
        $this->assertSame('\'=HYPERLINK("x")', $row[0]);
        $this->assertSame(['', '', '12500', '2,5', '', '0', '', 'Survei; "café"'], array_slice($row, 5, 8));
    }

    #[Group('KF-19')]
    public function test_pdf_is_a4_and_follows_filters(): void
    {
        $this->evaluate('Event Maret', [], ['tanggal_mulai' => '2026-03-01', 'tanggal_selesai' => '2026-03-02']);
        $this->evaluate('Event Mei', [], ['tanggal_mulai' => '2026-05-01', 'tanggal_selesai' => '2026-05-02']);

        $data = [];
        View::composer('laporan.pdf', function (\Illuminate\View\View $view) use (&$data): void {
            $data = $view->getData();
        });

        $response = $this->switchTo($this->head)->get(route('laporan.pdf', ['dari' => '2026-05-01']))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('laporan-dampak-event-2026-12-27.pdf');

        $this->assertSame(['Event Mei'], $data['evaluations']->pluck('event.nama_event')->all());
        $this->assertSame('Mulai 1 Mei 2026', $data['periodLabel']);
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('841.890 595.280', $response->getContent());
    }

    #[Group('KF-19')]
    public function test_pdf_over_limit_asks_user_to_narrow_filter(): void
    {
        $first = $this->evaluate('Event A', [])->event;
        $rows = array_fill(0, 300, $first->getAttributes());
        DB::table('events')->insert(array_map(fn (array $row): array => array_diff_key($row, ['id_event' => true]), $rows));
        DB::table('event_evaluations')->insert(Event::whereKeyNot($first->id_event)->pluck('id_event')->map(fn (int $id): array => [
            'id_event' => $id, 'submitted_by' => $this->head->id_user, 'sumber_data' => 'Survei', 'periode_pengumpulan' => 'Mei', 'status_validasi' => 'tervalidasi',
        ])->all());

        $this->report()->assertOk()->assertSee('PDF memuat paling banyak 300 event')->assertDontSee('Unduh PDF')->assertSee('Unduh CSV');
        $this->get(route('laporan.pdf', ['dari' => '2026-01-01']))->assertRedirect(route('laporan.index', ['dari' => '2026-01-01']));
        $this->followingRedirects()->get(route('laporan.pdf'))->assertOk()->assertSee('Persempit rentang tanggal atau kategori untuk mengunduh PDF');
        $this->assertCount(301, $this->csvRows());
    }

    #[Group('KF-18')]
    public function test_seeders_can_run_repeatedly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = [Event::count(), DB::table('event_evaluations')->orderBy('id_evaluasi')->get()->toArray()];
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals($before, [Event::count(), DB::table('event_evaluations')->orderBy('id_evaluasi')->get()->toArray()]);
        $summary = $this->report()->viewData('summary');
        $this->assertEquals(['value' => 189300, 'missing' => 0], $summary['total_pengunjung']);
        $this->assertEquals(['value' => 2.5, 'missing' => 1], $summary['rata_lama_tinggal_hari']);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $eventValues
     */
    private function evaluate(string $name, array $values, array $eventValues = []): EventEvaluation
    {
        $event = Event::factory()->create([
            'nama_event' => $name, 'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-03', 'status_event' => Event::STATUS_PUBLISHED, ...$eventValues,
        ]);

        return EventEvaluation::factory()->for($event)->create([
            'status_validasi' => EventEvaluation::STATUS_VALIDATED, 'validated_at' => '2026-12-01 00:00:00', ...$values,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function report(array $filters = []): TestResponse
    {
        return $this->switchTo($this->head)->get(route('laporan.index', $filters));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<int, string>>
     */
    private function csvRows(array $filters = []): array
    {
        $content = $this->switchTo($this->head)->get(route('laporan.csv', $filters))->streamedContent();
        $lines = explode("\r\n", trim(substr($content, 3)));

        return array_map(fn (string $line): array => str_getcsv($line, ';', '"', ''), array_slice($lines, 1));
    }
}
