<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\EventPromotion;
use App\Models\Organizer;
use App\Models\PermitApplication;
use App\Models\PermitDocument;
use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DesignComponentTest extends TestCase
{
    use InteractsWithViews;

    public function test_component_showcase_is_not_available_outside_local(): void
    {
        $this->get('/_komponen')->assertNotFound();
    }

    public function test_every_application_status_has_a_badge(): void
    {
        $template = file_get_contents(resource_path('views/components/badge.blade.php'));
        $models = [Event::class, EventEvaluation::class, EventPromotion::class, Organizer::class, PermitApplication::class, PermitDocument::class];

        foreach ($models as $model) {
            foreach (array_keys($model::STATUS_LABELS) as $status) {
                $this->assertStringContainsString("'{$status}'", $template, "Status {$status} belum dipetakan.");
            }
        }
    }

    public function test_badge_uses_the_same_terms_as_the_application(): void
    {
        foreach ([Event::class, EventEvaluation::class, EventPromotion::class, Organizer::class, PermitApplication::class, PermitDocument::class] as $model) {
            foreach ($model::STATUS_LABELS as $status => $label) {
                // Event memakai "Revisi" dan evaluasi "Perlu revisi" untuk nilai yang sama.
                $expected = $model === Event::class && $status === Event::STATUS_REVISION ? 'Perlu revisi' : $label;

                $this->blade('<x-badge :status="$status" />', ['status' => $status])->assertSee(">{$expected}<", false);
            }
        }
    }

    public function test_title_escapes_text_and_marks_serif_words(): void
    {
        $this->blade('<x-title :text="$text" />', ['text' => '<script> *event*'])
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('italic">event</em>', false);
    }

    public function test_photo_without_file_shows_only_a_color_block(): void
    {
        $this->blade('<x-photo alt="Sekaten" />')->assertDontSee('<img', false)->assertDontSee('Sekaten');
        $this->blade('<x-photo src="foto/tidak-ada.jpg" alt="Sekaten" />')->assertDontSee('<img', false)->assertDontSee('Sekaten');
        $this->blade('<x-photo src="candi.jpg" alt="Candi" />')->assertSee('alt="Candi"', false);
    }

    public function test_gallery_shows_small_photos_only_when_available(): void
    {
        $photo = ['src' => 'candi.jpg', 'alt' => 'Candi'];

        $this->blade('<x-public.event-gallery :photos="$photos" />', ['photos' => [$photo]])->assertSee('object-contain')->assertDontSee('<ul', false);
        $gallery = $this->blade('<x-public.event-gallery :photos="$photos" />', ['photos' => array_fill(0, 6, $photo)]);
        $this->assertSame(4, substr_count((string) $gallery, '<img'));
    }

    #[DataProvider('roles')]
    public function test_sidebar_shows_every_menu_of_the_role(string $role): void
    {
        $menu = config("peran.{$role}.menu");
        $view = $this->blade('<x-staff.sidebar :role="$role" :active="$active" />', ['role' => $role, 'active' => $menu[0]['route']]);

        foreach ($menu as $item) {
            $view->assertSee($item['label'])->assertSee('href="'.route($item['route']).'"', false);
        }

        $this->assertSame(1, substr_count((string) $view, 'aria-current="page"'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function roles(): array
    {
        return [
            'admin' => ['admin'],
            'kepala dinas' => ['kepala_dinas'],
            'staf dinas' => ['staf_dinas'],
            'penyelenggara' => ['penyelenggara'],
            'masyarakat' => ['masyarakat'],
        ];
    }
}
