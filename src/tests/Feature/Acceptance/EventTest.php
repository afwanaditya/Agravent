<?php

namespace Tests\Feature\Acceptance;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\PermitApplication;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;

/**
 * Epik 2 PRD: US-04 s.d. US-07.
 */
class EventTest extends AuthTestCase
{
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-04-01 03:00:00');
        $this->staff = $this->createUser('staf_dinas');
    }

    /**
     * @return array<string, string|int>
     */
    private function input(): array
    {
        return [
            'nama_event' => 'Festival Uji', 'deskripsi' => 'Deskripsi', 'penanggung_jawab' => 'Sari',
            'id_kategori' => EventCategory::factory()->create()->id_kategori, 'id_lokasi' => Location::factory()->create()->id_lokasi,
            'tanggal_mulai' => '2027-05-02', 'tanggal_selesai' => '2027-05-03', 'waktu_mulai' => '09:00', 'waktu_selesai' => '17:00',
        ];
    }

    #[Group('KF-04')]
    #[TestDox('Staf mengelola kategori, nama kategori ganda ditolak')]
    public function test_kf04_staff_manages_master_data_without_duplicates(): void
    {
        $this->actingAs($this->staff);

        $this->post('/staf-dinas/kategori', ['nama_kategori' => 'Kuliner'])->assertSessionHasNoErrors();
        $this->post('/staf-dinas/kategori', ['nama_kategori' => 'Kuliner'])->assertSessionHasErrors('nama_kategori');
        $category = EventCategory::sole();
        $this->put("/staf-dinas/kategori/{$category->id_kategori}", ['nama_kategori' => 'Kuliner Malam'])->assertSessionHasNoErrors();
        $this->get('/staf-dinas/kategori')->assertSee('Kuliner Malam');
        $this->delete("/staf-dinas/kategori/{$category->id_kategori}");
        $this->assertModelMissing($category);
    }

    #[Group('KF-04')]
    #[TestDox('Nama kategori unik tanpa membedakan huruf besar dan kecil')]
    public function test_kf04_category_name_is_unique_ignoring_case(): void
    {
        $category = EventCategory::factory()->create(['nama_kategori' => 'Seni Édisi']);
        $other = EventCategory::factory()->create();
        $this->actingAs($this->staff);

        $this->post('/staf-dinas/kategori', ['nama_kategori' => 'SENI éDISI'])->assertSessionHasErrors(['nama_kategori' => 'Nama kategori sudah digunakan.']);
        $this->put("/staf-dinas/kategori/{$other->id_kategori}", ['nama_kategori' => 'seni édisi'])->assertSessionHasErrors('nama_kategori');
        $this->put("/staf-dinas/kategori/{$category->id_kategori}", ['nama_kategori' => 'SENI ÉDISI'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('event_categories', 2);
    }

    #[Group('KF-04')]
    #[TestDox('Kombinasi nama dan alamat lokasi unik; nama sama di alamat lain diterima')]
    public function test_kf04_location_name_and_address_are_unique_together(): void
    {
        $input = ['nama_lokasi' => 'Taman Budaya', 'alamat' => 'Jl. Sriwedani 1', 'kecamatan' => 'Gondomanan'];
        $this->actingAs($this->staff)->post('/staf-dinas/lokasi', $input)->assertSessionHasNoErrors();
        $location = Location::sole();

        $this->post('/staf-dinas/lokasi', [...$input, 'nama_lokasi' => 'TAMAN budaya', 'alamat' => 'JL. SRIWEDANI 1', 'kecamatan' => 'Lain'])
            ->assertSessionHasErrors(['nama_lokasi' => 'Lokasi dengan nama dan alamat ini sudah ada.']);
        $this->post('/staf-dinas/lokasi', [...$input, 'alamat' => 'Jl. Lain 2'])->assertSessionHasNoErrors();
        $this->post('/staf-dinas/lokasi', [...$input, 'nama_lokasi' => 'Gedung Lain'])->assertSessionHasNoErrors();
        $this->put("/staf-dinas/lokasi/{$location->id_lokasi}", [...$input, 'kecamatan' => 'Kraton'])->assertSessionHasNoErrors();
        $this->put('/staf-dinas/lokasi/'.Location::where('alamat', 'Jl. Lain 2')->value('id_lokasi'), $input)->assertSessionHasErrors('nama_lokasi');

        $this->assertDatabaseCount('locations', 3);
    }

    #[Group('KF-04')]
    #[TestDox('Data master yang dipakai event tidak bisa dihapus, hanya dinonaktifkan')]
    public function test_kf04_used_master_data_can_only_be_deactivated(): void
    {
        $event = Event::factory()->create();
        $targets = ['kategori' => $event->category, 'lokasi' => $event->location, 'penyelenggara' => $event->organizer];
        $this->actingAs($this->staff);

        foreach ($targets as $resource => $model) {
            $this->delete("/staf-dinas/{$resource}/{$model->getKey()}")->assertSessionHas('error');
            $this->assertModelExists($model);
            $this->patch("/staf-dinas/{$resource}/{$model->getKey()}/nonaktifkan")->assertSessionHas('status');
        }

        $this->get('/staf-dinas/dashboard'); // menghabiskan pesan sukses yang memuat nama data
        $this->get('/kelola-event/tambah')->assertOk()
            ->assertDontSee($event->category->nama_kategori)->assertDontSee($event->location->nama_lokasi)->assertDontSee($event->organizer->nama_organisasi);
        $this->get("/kelola-event/{$event->id_event}")->assertOk()->assertSee($event->category->nama_kategori);
    }

    #[Group('KF-05')]
    #[TestDox('Penyelenggara menyimpan event sebagai draft dan dapat memperbaruinya')]
    public function test_kf05_organizer_saves_and_updates_draft(): void
    {
        $organizer = Organizer::factory()->create();
        $input = $this->input();

        $this->actingAs($organizer->user)->post('/kelola-event', [...$input, 'status_event' => 'terpublikasi'])->assertSessionHasNoErrors();
        $event = Event::sole();
        $this->assertSame(['draft', $organizer->id_penyelenggara], [$event->status_event, $event->id_penyelenggara]);

        $this->put("/kelola-event/{$event->id_event}", [...$input, 'nama_event' => 'Festival Baru'])->assertSessionHasNoErrors();
        $this->assertSame(['Festival Baru', 'draft'], [$event->refresh()->nama_event, $event->status_event]);
    }

    #[Group('KF-05')]
    #[TestDox('Tanggal selesai sebelum tanggal mulai ditolak; tanggal yang sama diterima')]
    public function test_kf05_end_date_before_start_date_is_rejected(): void
    {
        $this->actingAs(Organizer::factory()->create()->user);

        $this->post('/kelola-event', [...$this->input(), 'tanggal_selesai' => '2027-05-01'])
            ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.']);
        $this->assertDatabaseCount('events', 0);

        $this->post('/kelola-event', [...$this->input(), 'tanggal_selesai' => '2027-05-02'])->assertSessionHasNoErrors();
    }

    #[Group('KF-05')]
    #[TestDox('Semua kolom wajib divalidasi sebelum event disimpan')]
    public function test_kf05_required_fields_are_validated(): void
    {
        $this->actingAs(Organizer::factory()->create()->user)->post('/kelola-event')->assertSessionHasErrors(array_keys($this->input()));

        $this->assertDatabaseCount('events', 0);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[Group('KF-06')]
    #[DataProvider('schedules')]
    #[TestDox('Deteksi bentrok di kalender internal')]
    public function test_kf06_overlapping_events_at_the_same_location_are_marked(array $attributes, bool $isConflict): void
    {
        $first = Event::factory()->create(['nama_event' => 'Pentas Tari']);
        $second = Event::factory()->create([
            'nama_event' => 'Lomba Lukis', 'id_lokasi' => $first->id_lokasi, 'tanggal_mulai' => '2027-05-03', 'tanggal_selesai' => '2027-05-04', ...$attributes,
        ]);

        foreach ([$this->staff, $this->createUser('kepala_dinas')] as $user) {
            $calendar = $this->switchTo($user)->get('/kalender?bulan=2027-05')->assertOk();
            $this->assertSame(
                $isConflict ? [$first->id_event, $second->id_event] : [],
                collect($calendar->viewData('conflictingIds'))->sort()->values()->all(),
            );
            $detail = $this->get("/kelola-event/{$first->id_event}")->assertOk();
            $isConflict ? $detail->assertSee('Lomba Lukis') : $detail->assertDontSee('Lomba Lukis');
        }
    }

    /**
     * @return array<string, array{array<string, string>, bool}>
     */
    public static function schedules(): array
    {
        return [
            'tanggal dan jam beririsan' => [[], true],
            'jam tidak beririsan' => [['waktu_mulai' => '18:00', 'waktu_selesai' => '21:00'], false],
            'tanggal tidak beririsan' => [['tanggal_mulai' => '2027-05-04'], false],
            'event dibatalkan' => [['status_event' => 'dibatalkan'], false],
            'event diarsipkan' => [['status_event' => 'diarsipkan'], false],
        ];
    }

    #[Group('KF-06')]
    #[TestDox('Event di lokasi berbeda tidak dianggap bentrok')]
    public function test_kf06_different_locations_do_not_conflict(): void
    {
        Event::factory()->count(2)->create();

        $this->assertSame([], $this->actingAs($this->staff)->get('/kalender?bulan=2027-05')->viewData('conflictingIds'));
    }

    #[Group('KF-07')]
    #[TestDox('Permintaan revisi dan pembatalan ditolak tanpa alasan tertulis')]
    public function test_kf07_revision_and_cancellation_require_a_reason(): void
    {
        $event = Event::factory()->create();
        $url = "/kelola-event/{$event->id_event}/status";
        $this->actingAs($this->staff);

        $this->patch($url, ['status_event' => 'revisi', 'catatan_kelengkapan' => ' '])->assertSessionHasErrors('catatan_kelengkapan');
        $this->patch($url, ['status_event' => 'dibatalkan'])->assertSessionHasErrors('alasan_perubahan');
        $this->assertSame('draft', $event->refresh()->status_event);

        $this->patch($url, ['status_event' => 'revisi', 'catatan_kelengkapan' => 'Lengkapi deskripsi.'])->assertSessionHasNoErrors();
        $this->switchTo($event->organizer->user)->get("/kelola-event/{$event->id_event}")->assertSee('Lengkapi deskripsi.');
    }

    #[Group('KF-07')]
    #[TestDox('Event hanya bisa dipublikasikan setelah izinnya disetujui')]
    public function test_kf07_publication_requires_an_approved_permit(): void
    {
        $event = Event::factory()->create();
        $publish = fn () => $this->actingAs($this->staff)->patch("/kelola-event/{$event->id_event}/status", ['status_event' => 'terpublikasi']);

        $publish()->assertSessionHasErrors('status_event');
        $permit = PermitApplication::factory()->for($event)->create();

        foreach (['diajukan', 'verifikasi', 'perlu_revisi', 'menunggu_keputusan', 'ditolak'] as $status) {
            $permit->update(['status_izin' => $status]);
            $publish()->assertSessionHasErrors('status_event');
        }
        $this->assertSame('draft', $event->refresh()->status_event);

        $permit->update(['status_izin' => 'disetujui']);
        $publish()->assertSessionHasNoErrors();
        $this->assertSame('terpublikasi', $event->refresh()->status_event);
    }

    #[Group('KF-07')]
    #[Group('KF-14')]
    #[TestDox('Perubahan status langsung terlihat di portal publik')]
    public function test_kf07_status_is_synchronised_to_the_portal(): void
    {
        $event = Event::factory()->create();
        PermitApplication::factory()->for($event)->create(['status_izin' => 'disetujui']);
        $change = fn (array $input) => $this->actingAs($this->staff)->patch("/kelola-event/{$event->id_event}/status", $input)->assertSessionHasNoErrors();
        $portal = "/event/{$event->id_event}";

        $this->get($portal)->assertNotFound();
        $change(['status_event' => 'terpublikasi']);
        $this->get($portal)->assertOk();
        $change(['status_event' => 'dibatalkan', 'alasan_perubahan' => 'Cuaca ekstrem.']);
        $this->get($portal)->assertOk()->assertSee('Dibatalkan')->assertSee('Cuaca ekstrem.');
        $change(['status_event' => 'diarsipkan']);
        $this->get($portal)->assertNotFound();
    }
}
