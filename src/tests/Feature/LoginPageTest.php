<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventPromotion;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-01')]
class LoginPageTest extends AuthTestCase
{
    public function test_page_without_errors_has_no_alert_or_remember_option(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Masuk dengan email yang terdaftar di Dinas.')
            ->assertSee('Hubungi Dinas Pariwisata untuk dibuatkan akun.')
            ->assertSee('Buka kalender publik')
            ->assertDontSee('role="alert"', false)
            ->assertDontSee('aria-invalid', false)
            ->assertDontSee('type="checkbox"', false);
    }

    public function test_failed_login_is_announced_and_marks_the_invalid_field(): void
    {
        $page = $this->from('/login')->followingRedirects()->post('/login', ['email' => 'salah@contoh.test', 'password' => 'rahasia-salah']);

        $page->assertOk()
            ->assertSeeInOrder(['role="alert"', 'Email atau kata sandi salah.', 'name="email"', 'value="salah@contoh.test"', 'aria-invalid="true"'], false)
            ->assertDontSee('rahasia-salah');
        $this->assertSame(1, substr_count($page->getContent(), 'aria-invalid="true"'));
    }

    public function test_empty_form_marks_both_fields(): void
    {
        $page = $this->from('/login')->followingRedirects()->post('/login')
            ->assertSee('Email wajib diisi.')
            ->assertSee('Kata sandi wajib diisi.');

        $this->assertSame(2, substr_count($page->getContent(), 'aria-invalid="true"'));
    }

    public function test_collage_uses_only_live_posters_of_published_events(): void
    {
        $this->travelTo('2027-05-10 09:00:00');
        $this->eventWithPoster('Selesai', '2027-04-01');
        $this->eventWithPoster('Kedua', '2027-07-01');
        $this->eventWithPoster('Pertama', '2027-06-01');

        foreach ([Event::STATUS_DRAFT, Event::STATUS_REVISION, Event::STATUS_CANCELLED, Event::STATUS_ARCHIVED] as $status) {
            $this->eventWithPoster($status, '2027-05-11', $status);
        }

        $page = $this->get('/login')->assertOk();

        $this->assertSame(['Pertama', 'Kedua'], $page->viewData('collageEvents')->pluck('nama_event')->all());
    }

    private function eventWithPoster(string $name, string $date, string $status = Event::STATUS_PUBLISHED): void
    {
        $event = Event::factory()->create(['nama_event' => $name, 'tanggal_mulai' => $date, 'tanggal_selesai' => $date, 'status_event' => $status]);
        EventPromotion::factory()->live()->create(['id_event' => $event->id_event, 'poster_path' => 'poster/uji.jpg']);
    }
}
