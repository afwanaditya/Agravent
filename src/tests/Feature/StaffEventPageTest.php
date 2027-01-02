<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\PermitApplication;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-05')]
#[Group('KF-06')]
class StaffEventPageTest extends AuthTestCase
{
    private const FIELDS = [
        'id_penyelenggara', 'nama_event', 'deskripsi', 'id_kategori', 'id_lokasi', 'tanggal_mulai',
        'tanggal_selesai', 'waktu_mulai', 'waktu_selesai', 'penanggung_jawab',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2027-01-02 09:00', 'Asia/Jakarta'));
    }

    public function test_list_shows_permit_number_date_and_status_badges(): void
    {
        $changed = Event::factory()->create(['status_event' => 'terpublikasi', 'alasan_perubahan' => 'Hujan.', 'tanggal_mulai' => '2027-05-14', 'tanggal_selesai' => '2027-05-16']);
        PermitApplication::factory()->create(['id_event' => $changed->id_event, 'nomor_pengajuan' => 'IZN-2027-0001', 'status_izin' => 'ditolak']);
        PermitApplication::factory()->create(['id_event' => $changed->id_event, 'nomor_pengajuan' => 'IZN-2027-0002']);

        foreach (['draft', 'revisi', 'terpublikasi', 'dibatalkan', 'diarsipkan'] as $status) {
            Event::factory()->create(['status_event' => $status]);
        }

        $this->actingAs($this->createUser('staf_dinas'))->get('/kelola-event')->assertOk()
            ->assertSee('14 sampai 16 Mei 2027')->assertSee('IZN-2027-0002')->assertDontSee('IZN-2027-0001')->assertSee('Belum ada izin')
            ->assertSee(['>Jadwal berubah<', '>Draf<', '>Perlu revisi<', '>Terpublikasi<', '>Dibatalkan<', '>Diarsipkan<'], false)
            ->assertSee('Tambah event')->assertDontSee('name="q"', false);
    }

    public function test_list_is_paginated_and_has_an_empty_state(): void
    {
        $this->actingAs($this->createUser('staf_dinas'))->get('/kelola-event')->assertSee('Belum ada event.');
        Event::factory()->count(16)->create();

        $this->get('/kelola-event')->assertSee('Halaman 1 dari 2')->assertSee('page=2', false);
        $this->assertCount(1, $this->get('/kelola-event?page=2')->assertOk()->viewData('events'));
    }

    public function test_list_marks_upcoming_conflicts_for_staff_only(): void
    {
        $event = Event::factory()->create();
        $other = Event::factory()->create(['id_lokasi' => $event->id_lokasi]);
        Event::factory()->create();
        $past = Event::factory()->create(['tanggal_mulai' => '2026-05-01', 'tanggal_selesai' => '2026-05-03']);
        Event::factory()->create(['id_lokasi' => $past->id_lokasi, 'tanggal_mulai' => '2026-05-01', 'tanggal_selesai' => '2026-05-03']);

        $page = $this->actingAs($this->createUser('staf_dinas'))->get('/kelola-event')->assertSee('Bentrok jadwal');
        $this->assertEqualsCanonicalizing([$event->id_event, $other->id_event], $page->viewData('conflictingIds'));

        $this->switchTo($event->organizer->user)->get('/kelola-event')->assertSee($event->nama_event)->assertDontSee('Bentrok');
    }

    public function test_conflict_on_another_page_is_still_marked(): void
    {
        $event = Event::factory()->create(['tanggal_mulai' => '2027-12-01', 'tanggal_selesai' => '2027-12-02']);
        Event::factory()->count(15)->create(['tanggal_mulai' => '2027-11-30', 'tanggal_selesai' => '2027-11-30']);
        Event::factory()->create(['id_lokasi' => $event->id_lokasi, 'tanggal_mulai' => '2027-11-01', 'tanggal_selesai' => '2027-12-05']);

        $page = $this->actingAs($this->createUser('staf_dinas'))->get('/kelola-event')->assertSee('Bentrok jadwal');
        $this->assertContains($event->id_event, $page->viewData('conflictingIds'));
    }

    public function test_form_sends_the_same_fields_in_the_same_order_and_saves(): void
    {
        $organizer = Organizer::factory()->create();
        $content = $this->actingAs($this->createUser('staf_dinas'))->get('/kelola-event/tambah')->assertOk()->getContent();
        preg_match('~<form[^>]*form-v2.*?</form>~s', $content, $form);
        preg_match_all('~<(?:input|select|textarea)[^>]* name="([a-z_]+)"~', $form[0], $names);
        $this->assertSame(['_token', '_method', ...self::FIELDS], $names[1]);

        $input = array_combine(self::FIELDS, [
            $organizer->id_penyelenggara, 'Pentas Tari', 'Tari klasik.', EventCategory::factory()->create()->id_kategori,
            Location::factory()->create()->id_lokasi, '2027-03-01', '2027-03-02', '19:00', '22:00', 'Rina',
        ]);
        $this->post('/kelola-event', $input)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('events', [...$input, 'status_event' => 'draft']);
    }

    public function test_validation_errors_are_linked_to_their_fields(): void
    {
        $this->actingAs($this->createUser('staf_dinas'));
        $page = $this->from('/kelola-event/tambah')->followingRedirects()->post('/kelola-event', ['nama_event' => 'Tetap terisi'])->assertOk()
            ->assertSee('value="Tetap terisi"', false);

        foreach (array_diff(self::FIELDS, ['nama_event']) as $field) {
            $this->assertMatchesRegularExpression('~name="'.$field.'"[^>]*aria-describedby="'.$field.'-error"~s', $page->getContent());
            $page->assertSee("id=\"{$field}-error\"", false);
        }

        $page->assertSee('Deskripsi wajib diisi.')->assertDontSee('id="nama_event-error"', false);
    }

    public function test_detail_asks_for_confirmation_only_through_the_cancel_option(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Pentas *Malam* Jogja', 'status_event' => 'terpublikasi', 'alasan_perubahan' => 'Hujan deras.']);

        $this->actingAs($this->createUser('staf_dinas'))->get("/kelola-event/{$event->id_event}")->assertOk()
            ->assertSee('data-confirm-dibatalkan="Batalkan event Pentas *Malam* Jogja?', false)
            ->assertSee('Alasan perubahan jadwal')->assertSee('Hujan deras.')->assertSee('>Jadwal berubah<', false);

        $event->update(['status_event' => 'dibatalkan']);
        $this->get("/kelola-event/{$event->id_event}")->assertSee('Alasan pembatalan');
        $this->switchTo($this->createUser('kepala_dinas'))->get("/kelola-event/{$event->id_event}")->assertDontSee('data-confirm-dibatalkan', false);
    }

    public function test_calendar_marks_only_overlapping_days_and_links_to_the_permit(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Pasar Malam', 'tanggal_mulai' => '2027-04-28', 'tanggal_selesai' => '2027-05-04']);
        $other = Event::factory()->create(['nama_event' => 'Gelar Tari', 'id_lokasi' => $event->id_lokasi, 'tanggal_mulai' => '2027-05-03', 'tanggal_selesai' => '2027-05-08']);
        $permit = PermitApplication::factory()->create(['id_event' => $event->id_event]);

        foreach (['staf_dinas', 'kepala_dinas'] as $role) {
            $page = $this->switchTo($this->createUser($role))->get('/kalender?bulan=2027-05')->assertOk()
                ->assertSee('Tinjau pengajuan')->assertSee(route('izin.show', $permit), false)->assertSee(route('event.show', $other), false);
            preg_match_all('~data-hari-bentrok="([^"]+)"~', $page->getContent(), $days);
            $this->assertSame(['2027-05-03', '2027-05-04'], $days[1]);
        }

        $this->get('/kalender?bulan=2027-04')->assertSee('Pasar Malam')->assertDontSee('data-hari-bentrok', false)->assertDontSee('Tinjau pengajuan');
    }

    public function test_calendar_navigates_months_and_shortens_crowded_days(): void
    {
        Event::factory()->count(5)->create(['tanggal_mulai' => '2027-12-10', 'tanggal_selesai' => '2027-12-10']);

        $this->actingAs($this->createUser('staf_dinas'))->get('/kalender?bulan=2027-12')->assertOk()
            ->assertSee('Desember 2027')->assertSee('+2 lainnya')->assertSee(['bulan=2027-11', 'bulan=2028-01', 'tampilan=daftar'], false);
        $this->get('/kalender?bulan=2028-01')->assertSee('Januari 2028')->assertSee('Tidak ada event pada bulan ini.')->assertDontSee('lainnya');
    }

    public function test_mobile_agenda_lists_each_event_once(): void
    {
        $create = fn (string $name, string $from, string $until, array $extra = []): Event => Event::factory()
            ->create(['nama_event' => $name, 'tanggal_mulai' => $from, 'tanggal_selesai' => $until, ...$extra]);
        $long = $create('Pameran Panjang', '2027-06-01', '2027-08-31');
        $starting = $create('Pasar Seni', '2027-07-10', '2027-07-14');
        $clash = $create('Gelar Karya', '2027-07-12', '2027-08-02', ['id_lokasi' => $starting->id_lokasi]);
        $create('Juni Saja', '2027-06-29', '2027-06-30');
        $this->actingAs($this->createUser('staf_dinas'));

        $agenda = $this->agenda('2027-07');
        $this->assertSame([$long->id_event, $starting->id_event, $clash->id_event], $agenda['ids']);
        $this->assertStringContainsString('1 Jun sampai 31 Agu 2027', $agenda['text']);
        $this->assertMatchesRegularExpression('~Sedang berlangsung.*Pameran Panjang.*Sabtu, 10 Juli.*Pasar Seni.*Senin, 12 Juli.*Gelar Karya~s', $agenda['text']);
        $this->assertSame(2, substr_count($agenda['text'], 'Bentrok lokasi: 12 sampai 14 Jul 2027'));
        $this->assertSame(1, substr_count($agenda['html'], 'border-danger bg-danger-soft'));

        $this->assertSame([$long->id_event, $clash->id_event], $this->agenda('2027-08')['ids']);
        $this->assertStringNotContainsString('Bentrok', $this->agenda('2027-08')['text']);
        $this->assertStringNotContainsString('Sedang berlangsung', $this->agenda('2027-09')['text']);
    }

    public function test_conflict_running_since_last_month_is_marked_in_the_agenda(): void
    {
        $event = Event::factory()->create(['tanggal_mulai' => '2027-06-20', 'tanggal_selesai' => '2027-07-05']);
        Event::factory()->create(['id_lokasi' => $event->id_lokasi, 'tanggal_mulai' => '2027-06-25', 'tanggal_selesai' => '2027-07-03']);

        $this->actingAs($this->createUser('kepala_dinas'));
        $this->assertSame(2, substr_count($this->agenda('2027-07')['text'], 'Bentrok lokasi: 25 Jun sampai 3 Jul 2027'));
    }

    /**
     * @return array{html: string, text: string, ids: array<int, int>}
     */
    private function agenda(string $month): array
    {
        preg_match('~<ol aria-label="Agenda.*?</ol>~s', $this->get("/kalender?bulan={$month}")->assertOk()->getContent(), $matches);
        preg_match_all('~data-agenda-event="(\d+)"~', $matches[0], $ids);

        return ['html' => $matches[0], 'text' => strip_tags($matches[0]), 'ids' => array_map(intval(...), $ids[1])];
    }

    public function test_query_count_does_not_grow_with_events(): void
    {
        $location = Location::factory()->create();
        $make = fn (int $count) => PermitApplication::factory()->count($count)
            ->create(['id_event' => fn (): int => Event::factory()->create(['id_lokasi' => $location->id_lokasi])->id_event]);
        $this->actingAs($this->createUser('staf_dinas'));
        $this->get('/kelola-event');
        $make(2);
        $before = array_map($this->countQueries(...), ['/kelola-event', '/kalender?bulan=2027-05', '/kalender?bulan=2027-05&tampilan=daftar']);
        $make(5);

        $this->assertSame($before, array_map($this->countQueries(...), ['/kelola-event', '/kalender?bulan=2027-05', '/kalender?bulan=2027-05&tampilan=daftar']));
    }

    private function countQueries(string $url): int
    {

        $connection = $this->app['db']->connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        $this->get($url)->assertOk();
        $count = count($connection->getQueryLog());
        $connection->disableQueryLog();

        return $count;
    }
}
