<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\AuthTestCase;

class ErrorPageTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
    }

    #[DataProvider('errorPages')]
    public function test_error_page_is_in_indonesian_without_technical_detail(int $code, string $title): void
    {
        Route::get('/_uji', fn () => abort($code, $code === 403 ? '' : 'Rincian teknis'));

        $this->get('/_uji')->assertStatus($code)->assertSee($title)->assertSee('Kembali ke beranda')->assertSee(route('beranda'))->assertDontSee('Rincian teknis');
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function errorPages(): array
    {
        return [
            '403' => [403, 'Akses ditolak'],
            '404' => [404, 'Halaman tidak ditemukan'],
            '419' => [419, 'Halaman sudah kedaluwarsa'],
            '429' => [429, 'Terlalu banyak percobaan'],
            '500' => [500, 'Terjadi gangguan'],
            '503' => [503, 'Sedang dalam pemeliharaan'],
        ];
    }

    public function test_unknown_address_and_missing_record_hide_internal_names(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get('/event/999999')->assertNotFound()->assertDontSee('App\\Models')->assertDontSee(Event::class);
    }

    public function test_forbidden_page_shows_the_reason_from_the_application(): void
    {
        $this->actingAs($this->createUser('penyelenggara'))->get('/admin/akun')
            ->assertForbidden()->assertSee('Anda tidak memiliki hak akses ke halaman ini.');
    }

    public function test_server_error_page_does_not_query_the_database(): void
    {
        Route::get('/_uji', fn () => throw new RuntimeException('Rincian teknis'));
        DB::enableQueryLog();

        $this->get('/_uji')->assertStatus(500)->assertSee('Terjadi gangguan')->assertDontSee('Rincian teknis');
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_conflict_page_links_back_to_the_originating_page_of_this_site_only(): void
    {
        Route::get('/_uji', fn () => abort(409, 'Pengajuan sudah berubah.'));

        $this->get('/_uji', ['Referer' => url('/verifikasi/1')])->assertStatus(409)
            ->assertSee('Data ini sudah diproses orang lain')->assertSee('Muat ulang halaman')
            ->assertSee('href="'.url('/verifikasi/1').'"', false);
        $this->get('/_uji', ['Referer' => url('/').'.contoh.test/jebakan'])->assertStatus(409)->assertDontSee('jebakan');
    }

    #[DataProvider('waitingTimes')]
    public function test_throttle_page_shows_waiting_time_when_available(array $headers, string $wait): void
    {
        Route::get('/_uji', fn () => throw new ThrottleRequestsException('Too Many Attempts.', headers: $headers));

        $this->get('/_uji')->assertStatus(429)->assertSee("Silakan coba lagi {$wait}.")->assertDontSee('Too Many Attempts');
    }

    /**
     * @return array<string, array{array<string, int>, string}>
     */
    public static function waitingTimes(): array
    {
        return [
            'detik' => [['Retry-After' => 45], 'dalam 45 detik'],
            'menit' => [['Retry-After' => 61], 'dalam 2 menit'],
            'tanpa header' => [[], 'beberapa saat lagi'],
        ];
    }
}
