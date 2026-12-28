<?php

namespace Tests\Feature\Acceptance;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventPromotion;
use App\Models\Location;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;
use Tests\UploadsRealFiles;

/**
 * Epik 4 PRD: US-13 s.d. US-15.
 */
class PublicPortalTest extends AuthTestCase
{
    use UploadsRealFiles;

    /**
     * @return array<string, mixed>
     */
    private function promotionInput(): array
    {
        return ['judul_promosi' => 'Ayo Datang', 'deskripsi_publik' => 'Pentas seru', 'info_pelaksanaan' => 'Gratis', 'status_publikasi' => 'tayang'];
    }

    #[Group('KF-13')]
    #[TestDox('Promosi 1:1 dengan event, poster dioptimasi, dan bisa dinonaktifkan')]
    public function test_kf13_promotion_is_optimised_and_can_be_switched_off(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $url = "/kelola-event/{$event->id_event}/promosi";
        $this->actingAs($this->createUser('staf_dinas'));

        $this->put($url, [...$this->promotionInput(), 'poster' => UploadedFile::fake()->image('poster.png', 2400, 3000)])->assertSessionHasNoErrors();
        $promotion = EventPromotion::sole();
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('supabase_public')->get($promotion->poster_path));
        $this->assertSame([1200, 1500, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->get("/event/{$event->id_event}")->assertSee('Ayo Datang')->assertSee($promotion->posterUrl());

        $this->put($url, [...$this->promotionInput(), 'status_publikasi' => 'nonaktif'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('event_promotions', 1);
        $this->get("/event/{$event->id_event}")->assertOk()->assertDontSee('Ayo Datang')->assertDontSee($promotion->posterUrl());
    }

    #[Group('KF-13')]
    #[TestDox('Poster yang bukan gambar atau lebih dari 5 MB ditolak')]
    public function test_kf13_invalid_poster_is_rejected(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $this->actingAs($this->createUser('staf_dinas'));
        ob_start();
        imagepng(imagecreatetruecolor(10, 10));
        $png = ob_get_clean();

        foreach ([['poster.png', '<?php echo 1;'], ['poster.pdf', self::PDF], ['poster.png', str_pad($png, 5 * 1024 * 1024 + 1)]] as [$name, $content]) {
            $this->put("/kelola-event/{$event->id_event}/promosi", [...$this->promotionInput(), 'poster' => $this->upload($name, $content)])
                ->assertSessionHasErrors('poster');
        }
        $this->assertDatabaseCount('event_promotions', 0);
    }

    #[Group('KF-14')]
    #[DataProvider('statuses')]
    #[TestDox('Portal tanpa login hanya menampilkan event terpublikasi dan dibatalkan')]
    public function test_kf14_guest_only_sees_public_events(string $status, bool $isVisible): void
    {
        $event = Event::factory()->create(['status_event' => $status]);

        $this->get("/event/{$event->id_event}")->assertStatus($isVisible ? 200 : 404);

        foreach (['/?bulan=2027-05', '/event'] as $url) {
            $page = $this->get($url)->assertOk();
            $isVisible ? $page->assertSee($event->nama_event) : $page->assertDontSee($event->nama_event);
        }
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function statuses(): array
    {
        return [
            'draft' => ['draft', false], 'revisi' => ['revisi', false], 'diarsipkan' => ['diarsipkan', false],
            'terpublikasi' => ['terpublikasi', true], 'dibatalkan' => ['dibatalkan', true],
        ];
    }

    #[Group('KF-14')]
    #[TestDox('Perubahan jadwal wajib beralasan dan tampil sebagai label di portal')]
    public function test_kf14_changed_schedule_is_labelled(): void
    {
        $event = Event::factory()->create(['status_event' => 'terpublikasi']);
        $input = [
            ...$event->only(['nama_event', 'deskripsi', 'id_kategori', 'id_lokasi', 'waktu_mulai', 'waktu_selesai', 'penanggung_jawab']),
            'tanggal_mulai' => '2027-05-10', 'tanggal_selesai' => '2027-05-12',
        ];
        $this->actingAs($this->createUser('staf_dinas'));

        $this->put("/kelola-event/{$event->id_event}", $input)->assertSessionHasErrors('alasan_perubahan');
        $this->put("/kelola-event/{$event->id_event}", [...$input, 'alasan_perubahan' => 'Panggung direnovasi.'])->assertSessionHasNoErrors();

        $this->get("/event/{$event->id_event}")->assertSee('Jadwal Berubah')->assertSee('Panggung direnovasi.')->assertSee('10–12 Mei 2027');
    }

    #[Group('KF-15')]
    #[TestDox('Kata kunci, tanggal, kategori, dan lokasi dapat digabung dengan pagination')]
    public function test_kf15_filters_combine_with_pagination(): void
    {
        $match = [
            'status_event' => 'terpublikasi', 'deskripsi' => 'Pentas GAMELAN malam',
            'id_kategori' => EventCategory::factory()->create()->id_kategori, 'id_lokasi' => Location::factory()->create()->id_lokasi,
        ];
        Event::factory()->count(13)->create($match);
        Event::factory()->create([...$match, 'deskripsi' => 'Pameran']);
        Event::factory()->create([...$match, 'tanggal_mulai' => '2027-07-01', 'tanggal_selesai' => '2027-07-01']);
        Event::factory()->create([...$match, 'id_kategori' => EventCategory::factory()->create()->id_kategori]);
        Event::factory()->create([...$match, 'id_lokasi' => Location::factory()->create()->id_lokasi]);
        Event::factory()->create([...$match, 'status_event' => 'draft']);
        $query = ['q' => 'gamelan', 'dari' => '2027-05-01', 'sampai' => '2027-05-31', 'kategori' => $match['id_kategori'], 'lokasi' => $match['id_lokasi']];

        $first = $this->get('/event?'.http_build_query($query))->assertOk()->viewData('events');
        $this->assertSame([13, 12], [$first->total(), $first->count()]);
        $this->assertCount(1, $this->get($first->nextPageUrl())->assertOk()->viewData('events'));
    }
}
