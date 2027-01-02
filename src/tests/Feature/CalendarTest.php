<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-06')]
class CalendarTest extends AuthTestCase
{
    public function test_seeded_conflict_is_marked_on_calendar_and_detail(): void
    {
        $this->seed(DatabaseSeeder::class);
        $culinary = Event::where('nama_event', 'Pasar Kuliner Tempo Dulu')->sole();
        $showcase = Event::where('nama_event', 'Gelar Karya Kampung Wisata')->sole();

        $this->assertEqualsCanonicalizing(
            [$culinary->id_event, $showcase->id_event],
            Event::conflictingIds(Event::all()),
        );

        foreach (['staf_dinas', 'kepala_dinas'] as $role) {
            $this->switchTo($this->createUser($role));

            $this->get('/kalender?bulan=2027-07')->assertOk()->assertSee('Juli 2027')
                ->assertSee(['Pasar Kuliner Tempo Dulu', 'Gelar Karya Kampung Wisata', 'data-hari-bentrok'], false);
            $this->get('/kalender?bulan=2027-10')->assertSee('Karnaval Malam Budaya Jogja')->assertDontSee('data-hari-bentrok', false);
            $this->get("/kelola-event/{$culinary->id_event}")
                ->assertSee('Bentrok dengan 1 event lain')->assertSee('Gelar Karya Kampung Wisata');
        }

        $this->switchTo($culinary->organizer->user)->get("/kelola-event/{$culinary->id_event}")
            ->assertOk()->assertDontSee('Gelar Karya Kampung Wisata');
    }

    /**
     * @param  array<string, mixed>  $otherAttributes
     */
    #[DataProvider('overlapProvider')]
    public function test_conflict_requires_overlapping_dates_and_daily_hours(array $otherAttributes, bool $isConflict): void
    {
        $event = Event::factory()->create();
        $other = Event::factory()->create(['id_lokasi' => $event->id_lokasi, ...$otherAttributes]);

        $this->assertSame($isConflict ? [$other->id_event] : [], $event->conflicts()->modelKeys());
        $this->assertSame($isConflict ? [$event->id_event] : [], $other->conflicts()->modelKeys());
        $this->assertCount($isConflict ? 2 : 0, Event::conflictingIds(Event::all()));
    }

    /**
     * Event pembanding: 1 s.d. 3 Mei 2027, 09:00 s.d. 17:00.
     *
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function overlapProvider(): array
    {
        return [
            'jadwal sama' => [[], true],
            'hari terakhir beririsan' => [['tanggal_mulai' => '2027-05-03', 'tanggal_selesai' => '2027-05-05'], true],
            'mulai sehari setelahnya' => [['tanggal_mulai' => '2027-05-04', 'tanggal_selesai' => '2027-05-05'], false],
            'jam beririsan sebagian' => [['waktu_mulai' => '16:59', 'waktu_selesai' => '20:00'], true],
            'jam hanya bersentuhan' => [['waktu_mulai' => '17:00', 'waktu_selesai' => '20:00'], false],
            'lewat tengah malam tanpa irisan' => [['waktu_mulai' => '20:00', 'waktu_selesai' => '02:00'], false],
            'lewat tengah malam dengan irisan' => [['waktu_mulai' => '16:00', 'waktu_selesai' => '02:00'], true],
            'dibatalkan' => [['status_event' => 'dibatalkan'], false],
            'diarsipkan' => [['status_event' => 'diarsipkan'], false],
        ];
    }

    public function test_events_at_different_locations_do_not_conflict(): void
    {
        Event::factory()->count(2)->create();

        $this->assertSame([], Event::conflictingIds(Event::all()));
    }

    public function test_conflict_is_marked_even_when_the_other_event_is_filtered_out(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Event Tampil']);
        Event::factory()->create(['nama_event' => 'Event Tersaring', 'id_lokasi' => $event->id_lokasi]);

        $this->actingAs($this->createUser('staf_dinas'))
            ->get("/kalender?bulan=2027-05&kategori={$event->id_kategori}")
            ->assertViewHas('events', fn (Collection $events): bool => $events->pluck('nama_event')->all() === ['Event Tampil'])
            ->assertSee('data-hari-bentrok', false)->assertSee('Bentrok lokasi')->assertSee('Event Tersaring');
    }

    public function test_month_navigation_and_filters_work_in_both_views(): void
    {
        $category = EventCategory::factory()->create();
        $location = Location::factory()->create();
        Event::factory()->create(['nama_event' => 'Event Kategori', 'id_kategori' => $category->id_kategori]);
        Event::factory()->create(['nama_event' => 'Event Lokasi', 'id_lokasi' => $location->id_lokasi]);
        $this->actingAs($this->createUser('kepala_dinas'));

        foreach (['bulan', 'daftar'] as $view) {
            $url = "/kalender?tampilan={$view}&bulan=";

            $this->get("{$url}2027-05")->assertSee(['Event Kategori', 'Event Lokasi'])->assertSee(['bulan=2027-04', 'bulan=2027-06'], false);
            $this->get("{$url}2027-08")->assertDontSee(['Event Kategori', 'Event Lokasi']);
            $this->get("{$url}2027-05&kategori={$category->id_kategori}")->assertSee('Event Kategori')->assertDontSee('Event Lokasi');
            $this->get("{$url}2027-05&lokasi={$location->id_lokasi}")->assertSee('Event Lokasi')->assertDontSee('Event Kategori');
        }

        $this->get('/kalender?bulan=abc&kategori=x&lokasi[]=1')->assertOk();
    }

    public function test_other_roles_get_403(): void
    {
        foreach (['admin', 'penyelenggara', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role))->get('/kalender')->assertForbidden();
        }
    }
}
