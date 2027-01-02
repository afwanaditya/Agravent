<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPromotion;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-14')]
class PortalHomeComposerTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-05-10 09:00:00');
    }

    public function test_collage_uses_posters_of_three_nearest_published_events(): void
    {
        $this->withPoster($this->event('Sudah selesai', '2027-05-01'));
        $this->withPoster($this->event('Keempat', '2027-08-01'));
        $this->withPoster($this->event('Ketiga', '2027-07-01'));
        $this->withPoster($this->event('Pertama', '2027-05-10'));
        $this->withPoster($this->event('Kedua', '2027-06-01'));
        $this->withPoster($this->event('Batal', '2027-05-20', Event::STATUS_CANCELLED));
        $this->event('Tanpa poster', '2027-05-11');

        foreach ([Event::STATUS_DRAFT, Event::STATUS_REVISION, Event::STATUS_ARCHIVED] as $status) {
            $this->withPoster($this->event("Tersembunyi {$status}", '2027-05-11', $status));
        }

        $page = $this->get('/')->assertOk()->assertDontSee('Tersembunyi')->assertDontSee('Foto: Albertus');

        $this->assertSame(['Pertama', 'Kedua', 'Ketiga'], $page->viewData('collageEvents')->pluck('nama_event')->all());
    }

    public function test_month_section_follows_requested_month(): void
    {
        $this->event('Event Mei', '2027-05-12');
        $this->event('Event Juni', '2027-06-12');

        $this->get('/?bulan=2027-06')->assertOk()->assertSee('Event Juni')->assertDontSee('Event Mei');
    }

    public function test_empty_month_shows_nearest_upcoming_events(): void
    {
        $this->event('Selesai', '2027-04-01');
        $this->event('September', '2027-09-01');
        $this->event('Juli', '2027-07-01');
        $this->event('Batal', '2027-07-02', Event::STATUS_CANCELLED);
        $this->event('Draf', '2027-07-03', Event::STATUS_DRAFT);

        $page = $this->get('/')->assertSee('Belum ada event bulan ini · Event terdekat')->assertSee('Lihat event Juli 2027');
        $this->assertSame(['Juli', 'September'], $page->viewData('nearestEvents')->pluck('nama_event')->all());

        $page = $this->get('/?bulan=2027-08')->assertSee('Belum ada event di Agustus 2027 · Event terdekat');
        $this->assertSame(['September'], $page->viewData('nearestEvents')->pluck('nama_event')->all());

        $this->get('/?bulan=2027-07')->assertDontSee('Event terdekat');
    }

    public function test_home_without_events_shows_empty_state(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada event pada bulan ini.')
            ->assertSee('Foto: Albertus')->assertSee('href="'.route('portal.search').'"', false)->assertDontSee('judul-berlalu');
    }

    public function test_valid_category_filters_only_the_calendar(): void
    {
        $kept = $this->event('Event dipilih', '2027-05-12');
        $this->event('Event lain', '2027-05-13');
        $draft = $this->event('Event draf', '2027-05-14', Event::STATUS_DRAFT);
        $draft->update(['id_kategori' => $kept->id_kategori]);

        $page = $this->get("/?kategori={$kept->id_kategori}")->assertOk()->assertSee('Event lain')->assertDontSee('Event draf');

        $this->assertSame(['Event dipilih'], $this->calendarEventNames($page));
    }

    public function test_category_is_combined_with_month_and_kept_while_navigating(): void
    {
        $june = $this->event('Event Juni', '2027-06-12');
        $this->event('Juni kategori lain', '2027-06-13');
        $this->event('Event Mei', '2027-05-12')->update(['id_kategori' => $june->id_kategori]);

        $page = $this->get("/?bulan=2027-06&kategori={$june->id_kategori}")->assertOk();

        $this->assertSame(['Event Juni'], $this->calendarEventNames($page));

        foreach (['2027-05', '2027-07'] as $month) {
            $page->assertSee(route('beranda', ['bulan' => $month, 'kategori' => $june->id_kategori]));
        }
    }

    #[DataProvider('invalidCategories')]
    public function test_invalid_category_is_ignored(string $query): void
    {
        $inactive = EventCategory::factory()->create(['status_aktif' => false]);
        $this->event('Event satu', '2027-05-12');
        $this->event('Event dua', '2027-05-13')->update(['id_kategori' => $inactive->id_kategori]);

        $page = $this->get('/?'.str_replace('NONAKTIF', (string) $inactive->id_kategori, $query))->assertOk();

        $this->assertNull($page->viewData('selectedCategory'));
        $this->assertSame(['Event satu', 'Event dua'], $this->calendarEventNames($page));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCategories(): array
    {
        return [
            'kosong' => ['kategori='],
            'tidak ada' => ['kategori=999999'],
            'terlalu besar' => ['kategori=99999999999999999999'],
            'bukan angka' => ['kategori=abc'],
            'array' => ['kategori[]=1'],
            'nonaktif' => ['kategori=NONAKTIF'],
        ];
    }

    public function test_categories_show_public_event_count_and_latest_poster(): void
    {
        $category = EventCategory::factory()->create();
        $inCategory = function (string $name, string $date, string $status = Event::STATUS_PUBLISHED) use ($category): Event {
            $event = $this->event($name, $date, $status);
            $event->update(['id_kategori' => $category->id_kategori]);

            return $event;
        };
        $this->withPoster($inCategory('Lama', '2027-03-01'));
        $this->withPoster($inCategory('Baru', '2027-06-01'));
        $inCategory('Tanpa poster', '2027-07-01');
        $this->withPoster($inCategory('Draf', '2027-08-01', Event::STATUS_DRAFT));

        $shown = $this->get('/')->assertSee('3 event')->viewData('categories')->find($category->id_kategori);

        $this->assertSame('Baru', $shown->latestEventWithPoster->nama_event);
    }

    public function test_past_gallery_appears_only_when_a_finished_event_has_a_poster(): void
    {
        $finished = $this->event('Selesai berposter', '2027-04-01');
        $this->event('Selesai tanpa poster', '2027-04-20');

        $this->get('/')->assertDontSee('judul-berlalu')->assertDontSee('Selesai tanpa poster');

        $this->withPoster($finished);
        $page = $this->get('/')->assertSee('judul-berlalu')->assertSee('Selesai tanpa poster');

        $this->assertSame(['Selesai berposter', 'Selesai tanpa poster'], $page->viewData('pastEvents')->pluck('nama_event')->all());
    }

    public function test_category_filter_only_lists_active_categories(): void
    {
        EventCategory::factory()->create(['nama_kategori' => 'Kategori aktif']);
        EventCategory::factory()->create(['nama_kategori' => 'Kategori lama', 'status_aktif' => false]);

        $this->get('/')->assertSee('Kategori aktif')->assertDontSee('Kategori lama');
    }

    public function test_home_only_reads_and_query_count_does_not_grow_with_events(): void
    {
        $this->event('Event 1', '2027-05-12');
        $queries = $this->homeQueries();

        foreach (range(2, 6) as $number) {
            $this->event("Event {$number}", '2027-05-12');
        }

        $this->assertCount(count($queries), $this->homeQueries());

        foreach ($queries as $query) {
            $this->assertStringStartsWith('select', $query);
        }
    }

    private function event(string $name, string $date, string $status = Event::STATUS_PUBLISHED): Event
    {
        return Event::factory()->create([
            'nama_event' => $name,
            'status_event' => $status,
            'tanggal_mulai' => $date,
            'tanggal_selesai' => $date,
        ]);
    }

    private function withPoster(Event $event): void
    {
        EventPromotion::factory()->live()->create(['id_event' => $event->id_event, 'poster_path' => "poster/{$event->id_event}.webp"]);
    }

    /**
     * @return array<int, string>
     */
    private function calendarEventNames(TestResponse $page): array
    {
        return collect($page->viewData('weeks'))->pluck('bars')->collapse()->pluck('event.nama_event')->unique()->values()->all();
    }

    /**
     * @return array<int, string>
     */
    private function homeQueries(): array
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/')->assertOk();
        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }
}
