<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-05')]
class EventDraftTest extends AuthTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return [
            'nama_event' => 'Pentas Tari',
            'deskripsi' => 'Pentas tari klasik.',
            'id_kategori' => EventCategory::factory()->create()->id_kategori,
            'id_lokasi' => Location::factory()->create()->id_lokasi,
            'tanggal_mulai' => '2027-03-01',
            'tanggal_selesai' => '2027-03-02',
            'waktu_mulai' => '19:00',
            'waktu_selesai' => '22:00',
            'penanggung_jawab' => 'Rina',
            ...$overrides,
        ];
    }

    public function test_organizer_creates_draft_under_own_organizer(): void
    {
        $organizer = Organizer::factory()->create();
        $otherOrganizer = Organizer::factory()->create();

        $this->actingAs($organizer->user)->get('/kelola-event/tambah')->assertOk()->assertDontSee($otherOrganizer->nama_organisasi);
        $this->post('/kelola-event', $this->validInput([
            'id_penyelenggara' => $otherOrganizer->id_penyelenggara,
            'status_event' => 'terpublikasi',
            'created_by' => $otherOrganizer->id_user,
        ]))->assertSessionHasNoErrors();

        $event = Event::sole();
        $this->assertSame($organizer->id_penyelenggara, $event->id_penyelenggara);
        $this->assertSame($organizer->id_user, $event->created_by);
        $this->assertSame('draft', $event->status_event);
        $this->get("/kelola-event/{$event->id_event}")->assertOk()->assertSee('Pentas Tari');
    }

    public function test_staff_must_choose_an_active_organizer(): void
    {
        $staff = $this->createUser('staf_dinas');
        $organizer = Organizer::factory()->create();
        $inactiveOrganizer = Organizer::factory()->inactive()->create();
        $input = $this->validInput();

        $this->actingAs($staff)->get('/kelola-event/tambah')
            ->assertSee($organizer->nama_organisasi)->assertDontSee($inactiveOrganizer->nama_organisasi);
        $this->post('/kelola-event', $input)->assertSessionHasErrors(['id_penyelenggara' => 'Penyelenggara wajib diisi.']);
        $this->post('/kelola-event', [...$input, 'id_penyelenggara' => $inactiveOrganizer->id_penyelenggara])
            ->assertSessionHasErrors('id_penyelenggara');
        $this->post('/kelola-event', [...$input, 'id_penyelenggara' => $organizer->id_penyelenggara])->assertSessionHasNoErrors();

        $event = Event::sole();
        $this->assertSame($organizer->id_penyelenggara, $event->id_penyelenggara);
        $this->assertSame($staff->id_user, $event->created_by);
    }

    public function test_all_fields_are_required(): void
    {
        $this->actingAs(Organizer::factory()->create()->user)->post('/kelola-event')->assertSessionHasErrors([
            'nama_event' => 'Nama event wajib diisi.',
            'deskripsi' => 'Deskripsi wajib diisi.',
            'id_kategori' => 'Kategori wajib diisi.',
            'id_lokasi' => 'Lokasi wajib diisi.',
            'tanggal_mulai' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai' => 'Tanggal selesai wajib diisi.',
            'waktu_mulai' => 'Waktu mulai wajib diisi.',
            'waktu_selesai' => 'Waktu selesai wajib diisi.',
            'penanggung_jawab' => 'Penanggung jawab wajib diisi.',
        ]);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_schedule_must_not_end_before_it_starts(): void
    {
        $this->actingAs(Organizer::factory()->create()->user);

        $this->post('/kelola-event', $this->validInput(['tanggal_selesai' => '2027-02-28']))
            ->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.']);
        $this->post('/kelola-event', $this->validInput(['tanggal_selesai' => '2027-03-01', 'waktu_selesai' => '18:00']))
            ->assertSessionHasErrors(['waktu_selesai' => 'Waktu selesai harus setelah waktu mulai untuk event satu hari.']);
        $this->post('/kelola-event', $this->validInput(['tanggal_selesai' => '2027-03-01']))->assertSessionHasNoErrors();
    }

    public function test_inactive_master_data_is_hidden_and_rejected(): void
    {
        $category = EventCategory::factory()->inactive()->create();
        $location = Location::factory()->inactive()->create();

        $this->actingAs(Organizer::factory()->create()->user)->get('/kelola-event/tambah')
            ->assertDontSee($category->nama_kategori)->assertDontSee($location->nama_lokasi);
        $this->post('/kelola-event', $this->validInput(['id_kategori' => $category->id_kategori, 'id_lokasi' => $location->id_lokasi]))
            ->assertSessionHasErrors([
                'id_kategori' => 'Kategori yang dipilih tidak tersedia.',
                'id_lokasi' => 'Lokasi yang dipilih tidak tersedia.',
            ]);
    }

    public function test_organizer_cannot_access_events_of_another_organizer(): void
    {
        $ownEvent = Event::factory()->create();
        $otherEvent = Event::factory()->create();
        $this->actingAs($ownEvent->organizer->user);

        $this->get('/kelola-event')->assertSee($ownEvent->nama_event)->assertDontSee($otherEvent->nama_event);
        $this->get("/kelola-event/{$otherEvent->id_event}")->assertForbidden();
        $this->get("/kelola-event/{$otherEvent->id_event}/edit")->assertForbidden();
        $this->put("/kelola-event/{$otherEvent->id_event}", $this->validInput())->assertForbidden();
        $this->put("/kelola-event/{$otherEvent->id_event}", [])->assertForbidden();

        $this->assertSame($otherEvent->nama_event, $otherEvent->refresh()->nama_event);
    }

    #[DataProvider('statusProvider')]
    public function test_organizer_can_only_edit_draft_or_revision(string $status, bool $isEditable): void
    {
        $event = Event::factory()->create(['status_event' => $status]);
        $url = "/kelola-event/{$event->id_event}";
        $this->actingAs($event->organizer->user)->get($url)->assertOk();

        if ($isEditable) {
            $this->get("{$url}/edit")->assertOk()->assertSee('value="09:00"', false);
            $this->put($url, $this->validInput())->assertSessionHasNoErrors()->assertRedirect($url);
            $this->assertSame('Pentas Tari', $event->refresh()->nama_event);
            $this->assertSame($status, $event->status_event);
        } else {
            $this->get("{$url}/edit")->assertForbidden();
            $this->put($url, $this->validInput())->assertForbidden();
        }
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function statusProvider(): array
    {
        return [
            'draft' => ['draft', true],
            'revisi' => ['revisi', true],
            'terpublikasi' => ['terpublikasi', false],
            'dibatalkan' => ['dibatalkan', false],
            'diarsipkan' => ['diarsipkan', false],
        ];
    }

    public function test_staff_sees_all_events_and_editing_keeps_the_organizer(): void
    {
        [$event, $otherEvent] = Event::factory()->count(2)->create()->all();
        $this->actingAs($this->createUser('staf_dinas'));

        $this->get('/kelola-event')->assertSee([$event->nama_event, $otherEvent->nama_event]);
        $this->put("/kelola-event/{$event->id_event}", $this->validInput(['id_penyelenggara' => $otherEvent->id_penyelenggara]))
            ->assertSessionHasNoErrors();

        $this->assertSame($event->id_penyelenggara, $event->refresh()->id_penyelenggara);
        $this->assertSame('Pentas Tari', $event->nama_event);
    }

    public function test_account_without_active_organizer_cannot_create_event(): void
    {
        $users = [$this->createUser(), Organizer::factory()->inactive()->create()->user];

        foreach ($users as $user) {
            $this->switchTo($user)->get('/kelola-event')->assertOk();
            $this->get('/kelola-event/tambah')->assertRedirect('/kelola-event')->assertSessionHas('error');
            $this->post('/kelola-event', $this->validInput())->assertSessionHas('error');
        }

        $this->assertDatabaseCount('events', 0);
    }

    public function test_other_roles_get_403(): void
    {
        $event = Event::factory()->create();

        foreach (['admin', 'kepala_dinas', 'masyarakat'] as $role) {
            $this->switchTo($this->createUser($role))->get('/kelola-event')->assertForbidden();
            $this->get("/kelola-event/{$event->id_event}/edit")->assertForbidden();
            $this->post('/kelola-event', [])->assertForbidden();
        }
    }
}
