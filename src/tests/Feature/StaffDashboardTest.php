<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\Location;
use App\Models\Notification;
use App\Models\PermitApplication;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\AuthTestCase;

class StaffDashboardTest extends AuthTestCase
{
    private const URL = '/staf-dinas/dashboard';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-28 09:00', 'Asia/Jakarta'));
    }

    public function test_cards_show_counts_from_the_database(): void
    {
        $this->permit('diajukan');
        $this->permit('diajukan');
        $this->permit('verifikasi');
        $this->permit('perlu_revisi');
        $this->permit('disetujui');
        EventEvaluation::factory()->count(2)->create();
        EventEvaluation::factory()->create(['status_validasi' => EventEvaluation::STATUS_VALIDATED]);
        Event::factory()->count(4)->create(['status_event' => Event::STATUS_PUBLISHED]);
        Event::factory()->create(['status_event' => Event::STATUS_CANCELLED]);

        $page = $this->actingAs($this->createUser('staf_dinas'))->get(self::URL)->assertOk();

        $this->assertSame(['verifikasi' => 3, 'bentrok' => 0, 'evaluasi' => 2, 'event' => 4], $this->numbers($page->getContent()));
        $page->assertSee('Event terpublikasi')->assertDontSee('Event terbit')->assertSee('Tidak ada bentrok')->assertSee('3<span class="sr-only"> menunggu</span>', false);
    }

    public function test_queue_lists_five_permits_with_verifiable_ones_first(): void
    {
        $revision = $this->permit('perlu_revisi');
        $permits = collect(range(1, 4))->map(fn (): PermitApplication => $this->permit('diajukan'));
        $extra = $this->permit('perlu_revisi');
        $this->permit('menunggu_keputusan');
        $permits->first()->event->update(['tanggal_mulai' => '2027-08-01', 'tanggal_selesai' => '2027-08-31']);

        $page = $this->actingAs($this->createUser('staf_dinas'))->get(self::URL)->assertOk()
            ->assertSee('1 sampai 31 Agu 2027')->assertSee('Perlu revisi')
            ->assertSee($permits->first()->event->organizer->nama_organisasi)
            ->assertDontSee($extra->nomor_pengajuan);

        $this->assertSame(
            [...$permits->pluck('id_izin'), $revision->id_izin],
            $page->viewData('permits')->pluck('id_izin')->all(),
        );
    }

    public function test_conflicts_are_counted_once_and_link_to_the_calendar(): void
    {
        $location = Location::factory()->create(['nama_lokasi' => 'Alun-Alun Utara']);
        $event = fn (string $name, string $from, string $until, string $status = Event::STATUS_DRAFT): Event => Event::factory()->create([
            'nama_event' => $name, 'id_lokasi' => $location->id_lokasi, 'tanggal_mulai' => $from, 'tanggal_selesai' => $until, 'status_event' => $status,
        ]);
        $event('Juni A', '2027-06-01', '2027-06-10');
        $event('Juni B', '2027-06-08', '2027-06-12');
        $event('Maret A', '2027-03-01', '2027-03-02');
        $event('Maret B', '2027-03-02', '2027-03-05');
        $event('Batal', '2027-03-02', '2027-03-05', Event::STATUS_CANCELLED);
        $event('Lampau A', '2026-12-01', '2026-12-05');
        $event('Lampau B', '2026-12-01', '2026-12-30');

        $page = $this->actingAs($this->createUser('staf_dinas'))->get(self::URL)->assertOk()
            ->assertSee('Alun-Alun Utara, Maret 2027')
            ->assertSee('Juni A dan Juni B, 8 sampai 10 Jun 2027.')
            ->assertSee(route('kalender.index', ['bulan' => '2027-03', 'lokasi' => $location->id_lokasi]))
            ->assertDontSee('Lampau A');

        $this->assertSame(2, $this->numbers($page->getContent())['bentrok']);
        $this->get(route('kalender.index', ['bulan' => '2027-03', 'lokasi' => $location->id_lokasi]))->assertOk()->assertSee('Maret A')->assertSee('Bentrok');
    }

    public function test_ongoing_conflict_points_to_the_current_month(): void
    {
        $location = Location::factory()->create(['nama_lokasi' => 'Taman Budaya']);
        Event::factory()->count(2)->create(['id_lokasi' => $location->id_lokasi, 'tanggal_mulai' => '2026-11-20', 'tanggal_selesai' => '2027-01-05']);

        $this->actingAs($this->createUser('staf_dinas'))->get(self::URL)
            ->assertSee('Taman Budaya, Desember 2026')
            ->assertSee('20 Nov 2026 sampai 5 Jan 2027');
    }

    public function test_empty_dashboard_keeps_the_guide_only(): void
    {
        $this->actingAs($this->createUser('staf_dinas'))->get(self::URL)->assertOk()
            ->assertSee('Tidak ada pengajuan yang menunggu.')
            ->assertSee('Panduan staf')
            ->assertSee('Senin, 28 Desember 2026')
            ->assertDontSee('Perlu perhatian')
            ->assertDontSee('Buka di kalender');
    }

    #[DataProvider('greetings')]
    public function test_greeting_follows_jakarta_time(string $time, string $greeting): void
    {
        Carbon::setTestNow(Carbon::parse("2026-12-28 {$time}", 'Asia/Jakarta')->utc());

        $this->actingAs($this->createUser('staf_dinas', ['nama_lengkap' => 'Rina Wati']))->get(self::URL)
            ->assertSeeText("Selamat {$greeting}, Rina Wati")
            ->assertSee('RW');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function greetings(): array
    {
        return [
            'sebelum pagi' => ['03:59', 'malam'],
            'awal pagi' => ['04:00', 'pagi'],
            'akhir pagi' => ['10:59', 'pagi'],
            'awal siang' => ['11:00', 'siang'],
            'akhir siang' => ['14:59', 'siang'],
            'awal sore' => ['15:00', 'sore'],
            'akhir sore' => ['17:59', 'sore'],
            'awal malam' => ['18:00', 'malam'],
        ];
    }

    #[DataProvider('activeMenus')]
    public function test_active_menu_matches_the_page(string $role, string $url, string $label): void
    {
        $permit = $this->permit($role === 'kepala_dinas' ? 'menunggu_keputusan' : 'diajukan');
        $url = str_replace(['IZIN', 'EVENT'], [$permit->id_izin, $permit->id_event], $url);

        $content = $this->actingAs($this->createUser($role))->get($url)->assertOk()->getContent();
        preg_match('~<aside.*?</aside>~s', $content, $sidebar);
        preg_match_all('~<a [^>]*aria-current="page"[^>]*>\s*([^<]+?)\s*<~', $sidebar[0], $active);

        $this->assertSame([$label], $active[1]);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function activeMenus(): array
    {
        return [
            'staf beranda' => ['staf_dinas', self::URL, 'Beranda'],
            'staf antrean' => ['staf_dinas', '/verifikasi-izin', 'Verifikasi izin'],
            'staf detail izin' => ['staf_dinas', '/pengajuan-izin/IZIN', 'Verifikasi izin'],
            'staf detail event' => ['staf_dinas', '/kelola-event/EVENT', 'Kelola event'],
            'staf promosi' => ['staf_dinas', '/promosi-event', 'Promosi event'],
            'staf data master' => ['staf_dinas', '/staf-dinas/lokasi/tambah', 'Lokasi'],
            'kadis detail izin' => ['kepala_dinas', '/pengajuan-izin/IZIN', 'Persetujuan izin'],
            'kadis detail event' => ['kepala_dinas', '/kelola-event/EVENT', 'Kalender event'],
            'admin akun' => ['admin', '/admin/akun/tambah', 'Kelola akun'],
            'penyelenggara izin' => ['penyelenggara', '/pengajuan-izin', 'Pengajuan izin'],
            'ubah kata sandi' => ['penyelenggara', '/ubah-password', 'Ubah kata sandi'],
        ];
    }

    public function test_bell_has_a_dot_only_when_there_are_unread_notifications(): void
    {
        $staff = $this->createUser('staf_dinas');

        $this->actingAs($staff)->get(self::URL)->assertSee('Notifikasi, 0 belum dibaca')->assertDontSee('data-belum-dibaca');
        Notification::create(['id_user' => $staff->id_user, 'judul' => 'Uji', 'pesan' => 'Uji']);
        $this->get(self::URL)->assertSee('Notifikasi, 1 belum dibaca')->assertSee('data-belum-dibaca');
    }

    private function permit(string $status): PermitApplication
    {
        return PermitApplication::factory()->create(['status_izin' => $status]);
    }

    /**
     * @return array<string, int>
     */
    private function numbers(string $content): array
    {
        preg_match_all('~data-angka="(\w+)"[^>]*>(\d+)<~', $content, $matches);

        return array_map(intval(...), array_combine($matches[1], $matches[2]));
    }
}
