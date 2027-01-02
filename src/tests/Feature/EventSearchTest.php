<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPromotion;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-15')]
class EventSearchTest extends AuthTestCase
{
    public function test_keywords_match_name_and_description_case_insensitively(): void
    {
        $this->event(['nama_event' => 'Festival GAMELAN', 'deskripsi' => 'Musik di alun-alun']);
        $this->event(['nama_event' => 'Pasar Malam', 'deskripsi' => 'Diskon 50% dan gamelan']);
        $this->event(['nama_event' => 'Pameran Foto', 'deskripsi' => 'Seni rupa']);

        $this->assertResults(['q' => 'gAmElAn'], ['Festival GAMELAN', 'Pasar Malam']);
        $this->assertResults(['q' => 'musik festival'], ['Festival GAMELAN']);
        $this->assertResults(['q' => '50%'], ['Pasar Malam']);
        $this->assertResults(['q' => '%'], ['Pasar Malam']);
        $this->assertResults(['q' => '_'], []);
        $this->assertResults(['q' => "' OR 1=1 --"], []);
    }

    public function test_filters_can_be_combined(): void
    {
        $music = EventCategory::factory()->create(['nama_kategori' => 'Musik']);
        $tugu = Location::factory()->create(['nama_lokasi' => 'Tugu', 'kecamatan' => 'Jetis']);
        $museum = Location::factory()->create(['nama_lokasi' => 'Museum', 'kecamatan' => 'Wirobrajan']);

        $this->event(['nama_event' => 'Musik Tugu', 'id_kategori' => $music, 'id_lokasi' => $tugu]);
        $this->event(['nama_event' => 'Musik Museum', 'id_kategori' => $music, 'id_lokasi' => $museum]);
        $this->event(['nama_event' => 'Kuliner Tugu', 'id_lokasi' => $tugu]);
        $this->event(['nama_event' => 'Musik Akhir Tahun', 'id_kategori' => $music, 'id_lokasi' => $tugu, 'tanggal_mulai' => '2027-12-30', 'tanggal_selesai' => '2028-01-02']);

        $category = ['kategori' => $music->id_kategori];
        $this->assertResults($category, ['Musik Tugu', 'Musik Museum', 'Musik Akhir Tahun']);
        $this->assertResults([...$category, 'kecamatan' => 'Jetis'], ['Musik Tugu', 'Musik Akhir Tahun']);
        $this->assertResults(['lokasi' => $tugu->id_lokasi, 'q' => 'kuliner'], ['Kuliner Tugu']);
        $this->assertResults([...$category, 'kecamatan' => 'Jetis', 'dari' => '2027-05-03', 'sampai' => '2027-06-01', 'q' => 'musik'], ['Musik Tugu']);
        $this->assertResults(['lokasi' => $tugu->id_lokasi, 'kecamatan' => 'Wirobrajan'], []);
    }

    public function test_date_range_overlaps_and_may_be_open_or_reversed(): void
    {
        $this->event(['nama_event' => 'Acara Mei']);
        $this->event(['nama_event' => 'Acara Juli', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-07-02']);

        $this->assertResults(['dari' => '2027-05-04'], ['Acara Juli']);
        $this->assertResults(['dari' => '2027-05-03'], ['Acara Mei', 'Acara Juli']);
        $this->assertResults(['sampai' => '2027-05-01'], ['Acara Mei']);
        $this->assertResults(['dari' => '2027-07-31', 'sampai' => '2027-06-01'], ['Acara Juli']);
    }

    public function test_hidden_events_are_never_found(): void
    {
        foreach (array_keys(Event::STATUS_LABELS) as $status) {
            $this->event(['nama_event' => "Acara {$status}", 'status_event' => $status]);
        }

        $this->assertResults([], ['Acara terpublikasi', 'Acara dibatalkan']);
        $this->assertResults(['q' => 'acara'], ['Acara terpublikasi', 'Acara dibatalkan']);
    }

    public function test_pagination_keeps_filters(): void
    {
        for ($number = 1; $number <= 14; $number++) {
            $this->event(['nama_event' => "Konser {$number}"]);
        }
        $this->event(['nama_event' => 'Pameran']);

        $firstPage = $this->get('/event?q=konser&dari=2027-05-01&kategori=')->assertOk()->assertSee('14 event ditemukan');
        $this->assertCount(12, $firstPage->viewData('events'));
        $nextUrl = $firstPage->viewData('events')->nextPageUrl();
        $this->assertStringContainsString('q=konser&dari=2027-05-01&page=2', $nextUrl);

        $secondPage = $this->get($nextUrl)->assertOk()->assertSee('value="konser"', false)->assertSee('value="2027-05-01"', false);
        $this->assertCount(2, $secondPage->viewData('events'));

        $this->get('/event?q=konser&page=99')->assertRedirectContains('q=konser&page=2');
        $this->get('/event?q=konser&page=99999999999999999999')->assertOk();
        $this->get('/event?page=999999999999999999')->assertRedirectContains('page=2');
    }

    public function test_without_filters_current_month_calendar_is_shown(): void
    {
        $this->travelTo('2027-05-10 09:00:00');
        $this->event(['nama_event' => 'Acara Mei']);
        $this->event(['nama_event' => 'Acara Juli', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-07-02']);

        $page = $this->get('/event')->assertOk()->assertSee('Kalender Mei 2027');

        $this->assertSame(['Acara Mei'], $this->calendarEventNames($page));
        $this->assertSame(['Acara Juli', 'Acara Mei'], $page->viewData('events')->pluck('nama_event')->all());
        $page->assertSeeInOrder(['datang</em>', 'Acara Juli', 'Sudah selesai', 'Acara Mei'], false);
    }

    public function test_requested_month_changes_only_the_calendar_and_keeps_filters(): void
    {
        $music = EventCategory::factory()->create();
        $this->event(['nama_event' => 'Musik Mei', 'id_kategori' => $music]);
        $this->event(['nama_event' => 'Musik Juli', 'id_kategori' => $music, 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-07-02']);
        $this->event(['nama_event' => 'Kuliner Juli', 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-07-02']);
        $this->event(['nama_event' => 'Draf Juli', 'id_kategori' => $music, 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-07-02', 'status_event' => Event::STATUS_DRAFT]);

        $page = $this->get("/event?bulan=2027-07&kategori={$music->id_kategori}")->assertOk()->assertSee('Kalender Juli 2027')->assertDontSee('Draf Juli');

        $this->assertSame(['Musik Juli'], $this->calendarEventNames($page));
        $this->assertSame(['Musik Mei', 'Musik Juli'], $page->viewData('events')->pluck('nama_event')->all());

        foreach (['2027-06', '2027-08'] as $month) {
            $page->assertSee(route('portal.search', ['kategori' => $music->id_kategori, 'bulan' => $month]));
        }
    }

    public function test_filters_without_month_hide_the_calendar(): void
    {
        $this->event(['nama_event' => 'Festival']);

        $this->get('/event?q=festival')->assertOk()->assertSee('event</em>', false)->assertDontSee('id="kalender"', false)->assertSee('1 event ditemukan');
    }

    #[DataProvider('invalidMonths')]
    public function test_invalid_month_is_ignored(string $query): void
    {
        $this->travelTo('2027-05-10 09:00:00');
        $this->event(['nama_event' => 'Festival']);

        $this->get("/event?{$query}")->assertOk()->assertSee('Kalender Mei 2027');
        $this->get("/event?q=festival&{$query}")->assertOk()->assertDontSee('id="kalender"', false);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidMonths(): array
    {
        return ['kosong' => ['bulan='], 'bulan 13' => ['bulan=2027-13'], 'teks' => ['bulan=juni'], 'array' => ['bulan[]=2027-06']];
    }

    public function test_finished_event_keeps_its_changed_schedule_label(): void
    {
        $this->travelTo('2027-06-10 09:00:00');
        $this->event(['nama_event' => 'Festival', 'alasan_perubahan' => 'Hujan.']);

        $this->get('/event?q=festival')->assertSeeInOrder(['Jadwal berubah', 'Selesai</span>'], false);
    }

    public function test_pagination_keeps_requested_month(): void
    {
        Event::factory()->count(13)->create(['status_event' => Event::STATUS_PUBLISHED]);

        $this->assertStringContainsString('bulan=2027-05&page=2', $this->get('/event?bulan=2027-05')->viewData('events')->nextPageUrl());
    }

    public function test_empty_result_shows_message_and_reset(): void
    {
        $this->event();

        $this->get('/event?q=tidakada')->assertOk()
            ->assertSee('Tidak ada event yang cocok')
            ->assertSee('Coba kata kunci lain')
            ->assertSee('Hapus filter');
        $this->get('/event')->assertSee('1 event ditemukan')->assertDontSee('Hapus filter');
    }

    public function test_options_come_from_active_master_data(): void
    {
        $category = EventCategory::factory()->create(['nama_kategori' => 'Kategori Lama', 'status_aktif' => false]);
        $location = Location::factory()->create(['nama_lokasi' => 'Lokasi Lama', 'kecamatan' => 'Kecamatan Lama', 'status_aktif' => false]);
        Location::factory()->create(['nama_lokasi' => 'Lokasi Baru']);

        $this->get("/event?kategori={$category->id_kategori}&lokasi={$location->id_lokasi}&kecamatan=Kecamatan+Lama")->assertOk()
            ->assertSee('Lokasi Baru')
            ->assertDontSee('Kategori Lama')->assertDontSee('Lokasi Lama')->assertDontSee('Kecamatan Lama')
            ->assertViewHas('filters', []);
    }

    #[DataProvider('malformedQueries')]
    public function test_malformed_input_is_ignored(string $query): void
    {
        $this->event();

        $this->get("/event?{$query}")->assertOk()->assertViewHas('filters', [])->assertSee('1 event ditemukan');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedQueries(): array
    {
        return [
            'array' => ['q[]=a&dari[]=a&kategori[]=1&lokasi[]=1&kecamatan[]=a'],
            'tanggal mustahil' => ['dari=2027-02-31&sampai=besok'],
            'karakter kontrol' => ['q=%00%01'],
            'kategori teks' => ['kategori=abc&lokasi=-1'],
        ];
    }

    public function test_query_count_does_not_grow_with_results(): void
    {
        $this->event();
        $singleResult = $this->queryCount('/event');

        for ($number = 0; $number < 11; $number++) {
            EventPromotion::factory()->live()->create(['id_event' => $this->event()]);
        }

        $this->assertSame($singleResult, $this->queryCount('/event'));
    }

    public function test_gsap_script_is_loaded_only_on_portal(): void
    {
        $this->withVite();
        $hotFile = tempnam(sys_get_temp_dir(), 'hot');
        file_put_contents($hotFile, 'http://vite.test');
        Vite::useHotFile($hotFile);
        $event = $this->event();

        foreach (['/', '/event', "/event/{$event->id_event}"] as $url) {
            $this->get($url)->assertOk()->assertSee('resources/js/portal.js');
        }

        $this->get('/login')->assertOk()->assertSee('resources/js/app.js')->assertDontSee('portal.js');
        $this->actingAs($this->createUser('staf_dinas'));

        foreach ([route('staf_dinas.dashboard'), route('kalender.index'), route('event.show', $event)] as $url) {
            $this->get($url)->assertOk()->assertSee('resources/js/app.js')->assertDontSee('portal.js');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function event(array $attributes = []): Event
    {
        return Event::factory()->create(['status_event' => Event::STATUS_PUBLISHED, ...$attributes]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<int, string>  $names
     */
    private function assertResults(array $query, array $names): void
    {
        $events = $this->get(route('portal.search', $query))->assertOk()->viewData('events');

        $this->assertEqualsCanonicalizing($names, $events->pluck('nama_event')->all());
    }

    /**
     * @return array<int, string>
     */
    private function calendarEventNames(TestResponse $page): array
    {
        return collect($page->viewData('weeks'))->pluck('bars')->collapse()->pluck('event.nama_event')->unique()->values()->all();
    }

    private function queryCount(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();

        return count(DB::getQueryLog());
    }
}
