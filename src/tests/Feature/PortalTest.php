<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventPromotion;
use App\Models\PermitApplication;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-14')]
class PortalTest extends AuthTestCase
{
    public function test_guest_sees_only_published_and_cancelled_events(): void
    {
        foreach (array_keys(Event::STATUS_LABELS) as $status) {
            $events[$status] = Event::factory()->create(['nama_event' => "Acara {$status}", 'status_event' => $status]);
        }

        $page = $this->get('/?bulan=2027-05')->assertOk()->assertSee('Mei 2027')->assertSee('Masuk')->assertSee(route('login'));

        foreach ($events as $status => $event) {
            $isPublic = in_array($status, ['terpublikasi', 'dibatalkan'], true);
            $isPublic ? $page->assertSee("Acara {$status}") : $page->assertDontSee("Acara {$status}");
            $this->get("/event/{$event->id_event}")->assertStatus($isPublic ? 200 : 404);
        }

        $this->get('/event/999999')->assertNotFound();
    }

    public function test_hidden_event_is_also_404_for_logged_in_staff(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->createUser('staf_dinas'))->get(route('portal.event', $event))->assertNotFound();
        $this->get('/')->assertOk()->assertSee('Dashboard');
    }

    public function test_calendar_bars_span_weeks_and_neighbouring_months(): void
    {
        $event = Event::factory()->create([
            'status_event' => 'terpublikasi',
            'tanggal_mulai' => '2027-05-29',
            'tanggal_selesai' => '2027-06-02',
        ]);

        foreach (['2027-05', '2027-06'] as $month) {
            $this->get("/?bulan={$month}")
                ->assertSee('grid-column: 1 / span 3', false)
                ->assertSee('29 Mei – 2 Juni 2027');
        }

        $this->get('/?bulan=2027-05')->assertSee('grid-column: 6 / span 2', false);
        $this->get('/?bulan=2027-07')->assertDontSee($event->nama_event)->assertSee('Belum ada event pada bulan ini.');
        $this->get('/?bulan=2027-04')->assertSee('Lihat event Mei 2027')->assertSee(route('beranda', ['bulan' => '2027-05']));
    }

    #[DataProvider('invalidMonths')]
    public function test_invalid_month_falls_back_to_current_month(string $query): void
    {
        $this->travelTo('2027-05-31 18:00:00');

        $this->get("/?{$query}")->assertOk()->assertSee('Juni 2027');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidMonths(): array
    {
        return ['kosong' => [''], 'bulan 13' => ['bulan=2027-13'], 'array' => ['bulan[]=2027-01']];
    }

    public function test_detail_uses_live_promotion_and_falls_back_to_event_data(): void
    {
        $event = Event::factory()->create([
            'status_event' => 'terpublikasi',
            'nama_event' => 'Nama asli',
            'deskripsi' => 'Deskripsi asli',
        ]);
        $promotion = EventPromotion::factory()->create([
            'id_event' => $event->id_event,
            'judul_promosi' => 'Judul promosi',
            'deskripsi_publik' => 'Deskripsi publik',
            'info_pelaksanaan' => 'Tiket gratis',
            'poster_path' => 'poster/contoh.webp',
        ]);
        $url = route('portal.event', $event);

        foreach (['draf', 'nonaktif'] as $status) {
            $promotion->update(['status_publikasi' => $status]);
            $this->get($url)->assertSee('Nama asli')->assertSee('Deskripsi asli')->assertSee($event->location->alamat)
                ->assertSee('1–3 Mei 2027')->assertSee('09:00–17:00 WIB')
                ->assertDontSee('Judul promosi')->assertDontSee('Tiket gratis')->assertDontSee('contoh.webp');
            $this->get('/?bulan=2027-05')->assertDontSee('contoh.webp');
        }

        $promotion->update(['status_publikasi' => 'tayang']);
        $this->get($url)->assertSee('Judul promosi')->assertSee('Deskripsi publik')->assertSee('Tiket gratis')
            ->assertSee($promotion->posterUrl())->assertDontSee('Deskripsi asli');
        $this->get('/?bulan=2027-05')->assertSee($promotion->posterUrl());
    }

    public function test_changed_and_cancelled_events_show_label_and_reason(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $url = route('portal.event', $event);
        $this->get($url)->assertDontSee('Jadwal berubah')->assertDontSee('Dibatalkan');

        $event->update(['alasan_perubahan' => 'Bentrok jadwal panggung.']);
        $this->get($url)->assertSee('Jadwal berubah')->assertSee('Bentrok jadwal panggung.');
        $this->get('/?bulan=2027-05')->assertSee('(Jadwal berubah)');

        $event->update(['status_event' => 'dibatalkan', 'alasan_perubahan' => 'Cuaca buruk.']);
        $this->get($url)->assertSee('Dibatalkan')->assertSee('Cuaca buruk.')->assertDontSee('Jadwal berubah');
        $this->get('/?bulan=2027-05')->assertSee('Dibatalkan')->assertDontSee('(Jadwal berubah)');
    }

    public function test_detail_explains_the_latest_announcement(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $url = route('portal.event', $event);
        PermitApplication::factory()->create(['id_event' => $event->id_event, 'status_izin' => 'disetujui']);
        $this->get($url)->assertSee('Izin disetujui Dinas')->assertSee('Belum ada perubahan jadwal.')->assertDontSee('Baca pengumumannya');

        $event->update(['alasan_perubahan' => 'Panggung direnovasi.']);
        $this->get($url)->assertSeeInOrder(['Baca pengumumannya', '<h1', 'Panggung direnovasi.'], false)->assertDontSee('Belum ada perubahan jadwal.');

        $event->update(['status_event' => 'dibatalkan']);
        $this->get($url)->assertSee('Event ini tidak jadi diselenggarakan.')->assertDontSee('Izin disetujui Dinas');
    }

    public function test_permit_badge_requires_an_approved_permit(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $url = route('portal.event', $event);
        $this->get($url)->assertOk()->assertDontSee('Izin disetujui Dinas');

        $permit = PermitApplication::factory()->create(['id_event' => $event->id_event, 'status_izin' => 'menunggu_keputusan']);
        $this->get($url)->assertDontSee('Izin disetujui Dinas');

        $permit->update(['status_izin' => 'disetujui']);
        $this->get($url)->assertSee('Izin disetujui Dinas');
    }

    public function test_related_events_prefer_upcoming_then_same_month_then_same_category(): void
    {
        $this->travelTo('2027-04-01 09:00:00');
        $create = fn (string $name, string $date, array $attributes = []): Event => Event::factory()->create([
            'nama_event' => $name, 'status_event' => 'terpublikasi', 'tanggal_mulai' => $date, 'tanggal_selesai' => $date, ...$attributes,
        ]);
        $event = $create('Utama', '2027-05-10');
        $this->get(route('portal.event', $event))->assertDontSee('id="event-lainnya"', false);

        $category = ['id_kategori' => $event->id_kategori];
        $create('Lainnya', '2027-04-20');
        $create('Sekategori', '2027-09-01', $category);
        $create('Sekategori selesai', '2027-01-01', $category);
        $create('Sebulan', '2027-05-25');
        $create('Draf', '2027-05-11', ['status_event' => 'draft']);
        $create('Batal', '2027-05-12', ['status_event' => 'dibatalkan']);

        $page = $this->get(route('portal.event', $event))->assertOk()->assertDontSee('>Selesai<', false);
        $this->assertSame(['Sebulan', 'Sekategori', 'Lainnya'], $page->viewData('relatedEvents')->pluck('nama_event')->all());

        // Event selesai hanya mengisi tempat yang tersisa dan diberi badge.
        Event::where('nama_event', 'Lainnya')->update(['status_event' => 'diarsipkan']);
        $page = $this->get(route('portal.event', $event))->assertOk()->assertSeeInOrder(['Sekategori selesai', '>Selesai<'], false);
        $this->assertSame(['Sebulan', 'Sekategori', 'Sekategori selesai'], $page->viewData('relatedEvents')->pluck('nama_event')->all());
    }

    public function test_cancellation_reason_is_cleared_when_event_is_published_again(): void
    {
        $event = Event::factory()->create(['status_event' => 'dibatalkan', 'alasan_perubahan' => 'Cuaca buruk.']);
        PermitApplication::factory()->create(['id_event' => $event->id_event, 'status_izin' => 'disetujui']);

        $this->actingAs($this->createUser('staf_dinas'))
            ->patch(route('event.status.update', $event), ['status_event' => 'terpublikasi'])->assertSessionHasNoErrors();

        $this->assertNull($event->refresh()->alasan_perubahan);
        $this->assertSame('Cuaca buruk.', AuditLog::latest('id_log')->first()->data_sebelum['alasan_perubahan']);
        $this->get(route('portal.event', $event))->assertDontSee('Jadwal berubah');
    }
}
