<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPromotion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-13')]
class EventPromotionTest extends AuthTestCase
{
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('supabase_public');
        $this->staff = $this->createUser('staf_dinas');
        $this->actingAs($this->staff);
    }

    public function test_staff_creates_and_publishes_promotion_with_resized_poster(): void
    {
        $event = Event::factory()->create(['status_event' => Event::STATUS_PUBLISHED]);

        $this->get(route('event.show', $event))->assertOk()->assertSee('Buat materi promosi');
        $this->get(route('promosi.edit', $event))->assertOk();
        $this->submit($event, [
            'status_publikasi' => 'tayang',
            'poster' => UploadedFile::fake()->image('poster.jpg', 2400, 3000),
        ])->assertRedirect(route('promosi.edit', $event))->assertSessionHasNoErrors();

        $promotion = $event->refresh()->promotion;
        $this->assertSame($this->staff->id_user, $promotion->updated_by);
        $this->assertSame('tayang', $promotion->status_publikasi);
        $this->assertNotNull($promotion->tanggal_publikasi);

        $size = getimagesizefromstring(Storage::disk('supabase_public')->get($promotion->poster_path));
        $this->assertSame([1200, 1500, 'image/webp'], [$size[0], $size[1], $size['mime']]);

        $this->get(route('promosi.index'))->assertOk()->assertSee('Edit promosi');
    }

    public function test_first_publication_date_is_kept_and_editor_is_updated(): void
    {
        $event = Event::factory()->create(['status_event' => Event::STATUS_PUBLISHED]);
        $this->submit($event)->assertSessionHasNoErrors();
        $this->assertNull($event->refresh()->promotion->tanggal_publikasi);

        $this->submit($event, ['status_publikasi' => 'tayang']);
        $firstPublishedAt = $event->refresh()->promotion->tanggal_publikasi;
        $this->assertNotNull($firstPublishedAt);

        $otherStaff = $this->createUser('staf_dinas');
        $this->travel(2)->days();
        $this->switchTo($otherStaff);
        $this->submit($event, ['status_publikasi' => 'nonaktif']);
        $this->submit($event, ['status_publikasi' => 'tayang']);

        $promotion = $event->refresh()->promotion;
        $this->assertTrue($firstPublishedAt->equalTo($promotion->tanggal_publikasi));
        $this->assertSame($otherStaff->id_user, $promotion->updated_by);
        $this->assertSame(1, EventPromotion::count());
    }

    public function test_new_poster_replaces_old_file_and_missing_poster_keeps_it(): void
    {
        $event = Event::factory()->create();
        $this->submit($event, ['poster' => UploadedFile::fake()->image('a.png', 300, 200)]);
        $firstPath = $event->refresh()->promotion->poster_path;
        $this->assertSame(300, getimagesizefromstring(Storage::disk('supabase_public')->get($firstPath))[0]);

        $this->submit($event);
        $this->assertSame($firstPath, $event->refresh()->promotion->poster_path);

        $this->submit($event, ['poster' => UploadedFile::fake()->image('b.webp', 300, 200)]);
        $secondPath = $event->refresh()->promotion->poster_path;
        $this->assertNotSame($firstPath, $secondPath);
        $this->assertSame([$secondPath], Storage::disk('supabase_public')->allFiles());
    }

    public function test_sideways_jpeg_is_stored_upright(): void
    {
        $event = Event::factory()->create();
        $image = imagecreatetruecolor(400, 200);
        imagefilledrectangle($image, 0, 0, 199, 199, imagecolorallocate($image, 255, 0, 0));
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, 6, 0).pack('V', 0);
        $exif = "Exif\0\0".$tiff;
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $this->submit($event, ['poster' => UploadedFile::fake()->createWithContent('foto.jpg', $jpeg)])->assertSessionHasNoErrors();

        $poster = imagecreatefromstring(Storage::disk('supabase_public')->get($event->refresh()->promotion->poster_path));
        $this->assertSame([200, 400], [imagesx($poster), imagesy($poster)]);
        $this->assertGreaterThan(200, imagecolorat($poster, 100, 50) >> 16 & 0xFF);
        $this->assertLessThan(50, imagecolorat($poster, 100, 350) >> 16 & 0xFF);
    }

    /**
     * @return array<string, array{callable(): UploadedFile, string}>
     */
    public static function invalidPosters(): array
    {
        return [
            'skrip menyamar jpg' => [fn () => self::realUpload('a.jpg', '<?php echo 1;'), 'Poster harus berupa gambar JPG, PNG, atau WebP.'],
            'gif berekstensi png' => [fn () => self::realUpload('a.png', UploadedFile::fake()->image('a.gif')->getContent()), 'Poster harus berupa gambar JPG, PNG, atau WebP.'],
            'ekstensi html' => [fn () => self::realUpload('a.html', UploadedFile::fake()->image('a.jpg')->getContent()), 'Poster harus berekstensi .jpg, .jpeg, .png, atau .webp.'],
            'lebih dari 5 MB' => [fn () => UploadedFile::fake()->image('a.jpg')->size(5121), 'Ukuran poster maksimal 5 MB.'],
            'dimensi terlalu besar' => [fn () => UploadedFile::fake()->image('a.png', 6001, 10), 'Gambar poster rusak atau dimensinya melebihi 6000 x 6000 piksel.'],
            'png rusak' => [fn () => self::realUpload('a.png', substr(UploadedFile::fake()->image('a.png', 50, 50)->getContent(), 0, 40)), 'Gambar poster tidak dapat dibaca. Gunakan berkas lain.'],
        ];
    }

    #[DataProvider('invalidPosters')]
    public function test_invalid_poster_is_rejected(callable $poster, string $message): void
    {
        $event = Event::factory()->create();

        $this->submit($event, ['poster' => $poster()])->assertSessionHasErrors(['poster' => $message]);

        $this->assertSame(0, EventPromotion::count());
        $this->assertSame([], Storage::disk('supabase_public')->allFiles());
    }

    public function test_required_fields(): void
    {
        $event = Event::factory()->create();

        $this->put(route('promosi.update', $event), ['status_publikasi' => 'salah'])
            ->assertSessionHasErrors(['judul_promosi', 'deskripsi_publik', 'info_pelaksanaan', 'status_publikasi']);
    }

    public function test_promotion_can_only_go_live_for_published_event(): void
    {
        foreach (['draft', 'revisi', 'dibatalkan', 'diarsipkan'] as $status) {
            $event = Event::factory()->create(['status_event' => $status]);

            $this->submit($event, ['status_publikasi' => 'tayang'])->assertSessionHasErrors('status_publikasi');
            $this->submit($event)->assertSessionHasNoErrors();
        }
    }

    public function test_live_promotion_stays_editable_after_cancellation(): void
    {
        $event = Event::factory()->create(['status_event' => Event::STATUS_CANCELLED]);
        EventPromotion::factory()->live()->create(['id_event' => $event->id_event]);

        $this->submit($event, ['status_publikasi' => 'tayang', 'judul_promosi' => 'Judul baru'])->assertSessionHasNoErrors();

        $this->assertSame('Judul baru', $event->refresh()->promotion->judul_promosi);
    }

    public function test_other_roles_and_guests_are_rejected(): void
    {
        $event = Event::factory()->create(['status_event' => Event::STATUS_PUBLISHED]);

        foreach (['admin', 'kepala_dinas', 'penyelenggara', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role));
            $this->get(route('promosi.index'))->assertForbidden();
            $this->get(route('promosi.edit', $event))->assertForbidden();
            $this->submit($event)->assertForbidden();
        }

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get(route('promosi.edit', $event))->assertRedirect(route('login'));
        $this->assertSame(0, EventPromotion::count());
    }

    /**
     * Berkas fake menebak MIME dari namanya; berkas ini diperiksa dari isinya.
     */
    private static function realUpload(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'poster');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, null, null, true);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function submit(Event $event, array $changes = []): TestResponse
    {
        return $this->put(route('promosi.update', $event), [
            'judul_promosi' => 'Malam Karnaval',
            'deskripsi_publik' => 'Deskripsi untuk publik.',
            'info_pelaksanaan' => 'Gratis untuk umum.',
            'status_publikasi' => 'draf',
            ...$changes,
        ]);
    }
}
