<?php

namespace Tests\Feature;

use App\Models\Organizer;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\AuthTestCase;

/**
 * Pengaturan seperti di Vercel: sesi di cookie, cache array, dan aplikasi di belakang proxy.
 */
class CookieSessionTest extends AuthTestCase
{
    /** @var array<string, string> */
    private array $browserCookies = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'cookie']);
    }

    public function test_login_notifications_and_logout_work(): void
    {
        $this->createUser('penyelenggara', ['email' => 'budi@agravent.test']);

        $this->login('budi@agravent.test', 'salah')->assertRedirect();
        $this->browse('GET', route('login'))->assertOk()->assertSee('salah');
        $this->login('budi@agravent.test', 'password')->assertRedirect(route('penyelenggara.dashboard'));
        $this->browse('GET', route('notifikasi.index'))->assertOk();
        $this->browse('POST', route('logout'))->assertRedirect();
        $this->browse('GET', route('notifikasi.index'))->assertRedirect(route('login'));
    }

    public function test_long_input_keeps_errors_and_short_input(): void
    {
        $this->loginAsOrganizer();
        $form = route('event.create');

        $this->browse('GET', $form)->assertOk();
        $this->browse('POST', route('event.store'), [
            'nama_event' => 'Festival Tanpa Tanggal',
            'deskripsi' => str_repeat('Panjang sekali. ', 300),
        ], $form)->assertRedirect($form);

        $this->browse('GET', $form)->assertOk()
            ->assertSee('Festival Tanpa Tanggal')
            ->assertSee('Isian berikut terlalu panjang untuk ditampilkan kembali: Deskripsi.')
            ->assertDontSee('Panjang sekali.')
            ->assertSee('wajib');
    }

    public function test_short_input_is_not_touched(): void
    {
        $this->loginAsOrganizer();
        $form = route('event.create');

        $this->browse('GET', $form);
        $this->browse('POST', route('event.store'), ['deskripsi' => 'Deskripsi singkat'], $form);

        $this->browse('GET', $form)->assertSee('Deskripsi singkat')->assertDontSee('terlalu panjang');
    }

    public function test_many_long_fields_still_fit_in_the_cookie(): void
    {
        $this->loginAsOrganizer();
        $form = route('event.create');
        $input = [];

        foreach (range(1, 60) as $number) {
            $input["isian_{$number}"] = str_repeat('a', 500);
        }

        $this->browse('GET', $form);
        $this->browse('POST', route('event.store'), $input, $form)->assertRedirect($form);
        $this->browse('GET', $form)->assertOk()->assertSee('terlalu panjang untuk ditampilkan kembali');
    }

    public function test_other_session_drivers_keep_long_input(): void
    {
        config(['session.driver' => 'array']);
        $deskripsi = str_repeat('Panjang sekali. ', 300);

        $this->actingAs($this->createUser())->post(route('event.store'), ['deskripsi' => $deskripsi])
            ->assertSessionHasInput('deskripsi')->assertSessionMissing('error');
    }

    public function test_login_limiter_uses_its_own_store(): void
    {
        config(['cache.limiter' => 'file', 'cache.stores.file.path' => $path = sys_get_temp_dir().'/uji-limiter-'.bin2hex(random_bytes(6))]);
        $this->beforeApplicationDestroyed(fn () => Cache::store('file')->flush() && @rmdir($path));

        foreach (range(1, 6) as $attempt) {
            Cache::store('array')->flush();
            $response = $this->post(route('login'), ['email' => 'x@agravent.test', 'password' => 'salah']);
        }

        $this->assertStringContainsString('Terlalu banyak percobaan', json_encode(session('errors')));
    }

    public function test_forwarded_headers_are_only_used_behind_a_trusted_proxy(): void
    {
        Route::get('/uji-proxy', fn () => [request()->ip(), parse_url(url('/'), PHP_URL_SCHEME)]);
        $headers = ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'];

        $this->get('/uji-proxy', $headers)->assertExactJson(['127.0.0.1', 'http']);

        config(['trustedproxy.proxies' => '*']);
        $this->get('/uji-proxy', $headers)->assertExactJson(['203.0.113.9', 'https']);
    }

    private function loginAsOrganizer(): void
    {
        $user = $this->createUser('penyelenggara', ['email' => 'budi@agravent.test']);
        Organizer::factory()->create(['id_user' => $user->id_user]);
        $this->login('budi@agravent.test', 'password');
    }

    private function login(string $email, string $password): TestResponse
    {
        return $this->browse('POST', route('login'), ['email' => $email, 'password' => $password], route('login'));
    }

    /**
     * Bertindak seperti browser: cookie disimpan antar-request dan cookie di atas 4096 byte ditolak.
     *
     * @param  array<string, string>  $data
     */
    private function browse(string $method, string $url, array $data = [], ?string $from = null): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();
        array_map($this->app->forgetInstance(...), ['session.store', 'redirect', Redirector::class]);
        $this->app['cookie']->flushQueuedCookies();

        $response = $this->call($method, $url, $data, $this->browserCookies, [], $from ? ['HTTP_REFERER' => $from] : []);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertLessThanOrEqual(4096, strlen($cookie->getName().rawurlencode((string) $cookie->getValue())));
            $this->browserCookies[$cookie->getName()] = (string) $cookie->getValue();
        }

        return $response;
    }
}
