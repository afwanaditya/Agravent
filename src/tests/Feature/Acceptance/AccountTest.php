<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\AuthTestCase;

/**
 * Epik 1 PRD: US-01 s.d. US-03.
 */
class AccountTest extends AuthTestCase
{
    #[Group('KF-01')]
    #[TestDox('Pengguna dapat masuk dan keluar; password tersimpan sebagai hash')]
    public function test_kf01_user_logs_in_and_out(): void
    {
        $user = $this->createUser('staf_dinas');
        $this->assertTrue(Hash::isHashed($user->password_hash));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/staf-dinas/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/staf-dinas/dashboard')->assertRedirect('/login');
    }

    #[Group('KF-01')]
    #[TestDox('Akun nonaktif ditolak dan semua kegagalan login memberi pesan yang sama')]
    public function test_kf01_inactive_account_is_rejected_with_generic_message(): void
    {
        $active = $this->createUser();
        $inactive = $this->createUser(attributes: ['status_aktif' => false]);
        $attempts = [[$active->email, 'salah'], ['tidak-terdaftar@contoh.test', 'password'], [$inactive->email, 'password']];

        foreach ($attempts as [$email, $password]) {
            $this->post('/login', ['email' => $email, 'password' => $password])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
            $this->assertGuest();
        }
    }

    #[Group('KF-01')]
    #[TestDox('Ubah password wajib menyertakan password lama yang benar')]
    public function test_kf01_changing_password_requires_the_old_one(): void
    {
        $user = $this->createUser();
        $new = ['password' => 'PasswordBaru1', 'password_confirmation' => 'PasswordBaru1'];
        $this->actingAs($user);

        $this->put('/ubah-password', $new)->assertSessionHasErrors('password_lama');
        $this->put('/ubah-password', [...$new, 'password_lama' => 'salah'])->assertSessionHasErrors('password_lama');
        $this->assertTrue(Hash::check('password', $user->refresh()->password_hash));

        $this->put('/ubah-password', [...$new, 'password_lama' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('PasswordBaru1', $user->refresh()->password_hash));
    }

    #[Group('KF-01')]
    #[TestDox('Sesi berakhir otomatis setelah periode tidak aktif')]
    public function test_kf01_session_expires_after_inactivity(): void
    {
        $directory = sys_get_temp_dir().'/uji-sesi-'.bin2hex(random_bytes(6));
        mkdir($directory);
        $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($directory));
        config(['session.driver' => 'file', 'session.files' => $directory, 'session.lifetime' => 120]);
        $this->startFreshRequestState();

        $response = $this->post('/login', ['email' => $this->createUser()->email, 'password' => 'password']);
        $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue());

        $this->startFreshRequestState();
        $this->travel(119)->minutes();
        $this->get('/penyelenggara/dashboard')->assertOk();

        $this->startFreshRequestState();
        $this->travel(2)->minutes();
        $this->get('/penyelenggara/dashboard')->assertRedirect('/login');
    }

    /**
     * Membuang sesi dan user di memori, sehingga request berikutnya membaca
     * sesi dari penyimpanan seperti pada server sungguhan.
     */
    private function startFreshRequestState(): void
    {
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['auth']->forgetGuards();
    }

    #[Group('KF-02')]
    #[TestDox('Admin membuat akun, email duplikat ditolak, dan reset password berlaku')]
    public function test_kf02_admin_creates_account_and_resets_password(): void
    {
        $input = [
            'nama_lengkap' => 'Akun Baru', 'email' => 'baru@contoh.test', 'id_role' => $this->createUser('staf_dinas')->id_role,
            'instansi' => 'Dinas Pariwisata', 'status_aktif' => '1', 'password' => 'PasswordAwal1', 'password_confirmation' => 'PasswordAwal1',
        ];
        $this->actingAs($this->createUser('admin'));

        $this->post('/admin/akun', $input)->assertSessionHasNoErrors();
        $this->post('/admin/akun', [...$input, 'email' => 'BARU@contoh.test'])->assertSessionHasErrors('email');
        $account = User::where('email', 'baru@contoh.test')->sole();

        $this->put("/admin/akun/{$account->id_user}/password", ['password' => 'PasswordReset1', 'password_confirmation' => 'PasswordReset1'])
            ->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => $account->email, 'password' => 'PasswordAwal1'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $account->email, 'password' => 'PasswordReset1'])->assertRedirect('/staf-dinas/dashboard');
    }

    #[Group('KF-02')]
    #[Group('KF-20')]
    #[TestDox('Menonaktifkan akun tidak menghapus event miliknya dan tercatat di log audit')]
    public function test_kf02_deactivation_keeps_history_and_is_audited(): void
    {
        $event = Event::factory()->create();
        $owner = $event->organizer->user;
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->patch("/admin/akun/{$owner->id_user}/nonaktifkan")->assertRedirect();
        $this->assertFalse($owner->refresh()->status_aktif);
        $this->assertModelExists($event);

        $this->patch("/admin/akun/{$owner->id_user}/aktifkan")->assertRedirect();
        $this->assertTrue($owner->refresh()->status_aktif);
        $this->assertSame(
            [['nonaktifkan_akun', $admin->id_user], ['aktifkan_akun', $admin->id_user]],
            AuditLog::orderBy('id_log')->get()->map(fn (AuditLog $log): array => [$log->aksi, $log->id_user])->all(),
        );
    }

    #[Group('KF-03')]
    #[TestDox('Menu setiap peran berbeda dan tidak ada tautan menu yang berujung 403')]
    public function test_kf03_menu_only_links_to_permitted_pages(): void
    {
        $menus = [];

        foreach (['admin', 'kepala_dinas', 'staf_dinas', 'penyelenggara', 'masyarakat'] as $role) {
            $page = $this->switchTo($this->createUser($role))->followingRedirects()->get('/dashboard')->assertOk();
            preg_match_all('~href="'.preg_quote(url('/'), '~').'(/[^"]*)"~', $page->getContent(), $matches);
            $menus[$role] = array_unique($matches[1]);
            $this->assertNotEmpty($menus[$role]);

            foreach ($menus[$role] as $url) {
                $this->assertContains($this->get(html_entity_decode($url))->status(), [200, 302], "Menu {$url} untuk {$role}");
            }
        }

        $this->assertContains('/admin/akun', $menus['admin']);
        $this->assertNotContains('/admin/akun', $menus['staf_dinas']);
        $this->assertContains('/persetujuan-izin', $menus['kepala_dinas']);
        $this->assertNotContains('/persetujuan-izin', $menus['staf_dinas']);
        $this->assertCount(5, array_unique(array_map(json_encode(...), $menus)));
    }

    #[Group('KF-03')]
    #[TestDox('Perubahan peran oleh admin langsung mengubah hak akses di server')]
    public function test_kf03_role_change_takes_effect_on_the_server(): void
    {
        $user = $this->createUser('penyelenggara');
        $this->switchTo($user)->get('/verifikasi-izin')->assertForbidden();

        $this->switchTo($this->createUser('admin'))->put("/admin/akun/{$user->id_user}", [
            'nama_lengkap' => $user->nama_lengkap, 'email' => $user->email, 'id_role' => $this->createUser('staf_dinas')->id_role,
        ])->assertSessionHasNoErrors();

        $this->switchTo($user->fresh())->get('/verifikasi-izin')->assertOk();
        $this->get('/pengajuan-izin')->assertForbidden();
    }
}
