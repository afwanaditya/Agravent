<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Support\Facades\DB;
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

    public function test_home_features_three_nearest_published_events(): void
    {
        $this->event('Sudah selesai', '2027-05-01');
        $this->event('Keempat', '2027-08-01');
        $this->event('Ketiga', '2027-07-01');
        $this->event('Pertama', '2027-05-10');
        $this->event('Kedua', '2027-06-01');
        $this->event('Batal', '2027-05-20', Event::STATUS_CANCELLED);

        foreach ([Event::STATUS_DRAFT, Event::STATUS_REVISION, Event::STATUS_ARCHIVED] as $status) {
            $this->event("Tersembunyi {$status}", '2027-05-11', $status);
        }

        $page = $this->get('/')->assertOk()->assertDontSee('Tersembunyi');

        $this->assertSame(['Pertama', 'Kedua', 'Ketiga'], $page->viewData('featuredEvents')->pluck('nama_event')->values()->all());
        $this->assertSame(
            ['Pertama', 'Batal', 'Kedua', 'Ketiga', 'Keempat'],
            $page->viewData('listedEvents')->pluck('nama_event')->all(),
        );
    }

    public function test_other_month_only_features_events_of_that_month(): void
    {
        $this->event('Event Mei', '2027-05-12');
        $this->event('Event Juni', '2027-06-12');

        $page = $this->get('/?bulan=2027-06')->assertOk()->assertDontSee('Event Mei');

        $this->assertSame(['Event Juni'], $page->viewData('featuredEvents')->pluck('nama_event')->values()->all());
    }

    public function test_home_without_events_shows_empty_state(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada event yang akan datang.')->assertDontSee('Event sorotan');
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
