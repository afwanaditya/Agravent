<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-02')]
class UserManagementTest extends AuthTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createUser('admin', ['nama_lengkap' => 'Admin Uji', 'email' => 'admin-uji@agravent.test']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return [
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@agravent.test',
            'id_role' => Role::where('nama_role', 'staf_dinas')->value('id_role'),
            'instansi' => 'Dinas Pariwisata',
            'no_telepon' => '+62 812-3456-789',
            'status_aktif' => '1',
            'password' => 'password-awal',
            'password_confirmation' => 'password-awal',
            ...$overrides,
        ];
    }

    private function assertAudited(string $action, User $target, ?array $before, ?array $after): void
    {
        $log = AuditLog::sole();

        $this->assertSame($this->admin->id_user, $log->id_user);
        $this->assertSame($action, $log->aksi);
        $this->assertSame('users', $log->nama_tabel);
        $this->assertSame((string) $target->id_user, $log->record_id);
        $this->assertEquals($before, $log->data_sebelum);
        $this->assertEquals($after, $log->data_sesudah);
        $this->assertSame('127.0.0.1', $log->ip_address);
    }

    #[DataProvider('nonAdminRoleProvider')]
    public function test_non_admin_gets_403_on_every_route(string $role): void
    {
        $target = $this->createUser();
        $this->actingAs($this->createUser($role));
        $url = "/admin/akun/{$target->id_user}";

        $this->get('/admin/akun')->assertForbidden();
        $this->get('/admin/akun/tambah')->assertForbidden();
        $this->post('/admin/akun', $this->validInput())->assertForbidden();
        $this->get("{$url}/edit")->assertForbidden();
        $this->put($url, $this->validInput())->assertForbidden();
        $this->patch("{$url}/aktifkan")->assertForbidden();
        $this->patch("{$url}/nonaktifkan")->assertForbidden();
        $this->put("{$url}/password", ['password' => 'password-baru', 'password_confirmation' => 'password-baru'])->assertForbidden();
        $this->get('/admin/akun/999999/edit')->assertForbidden();

        $this->assertTrue($target->refresh()->status_aktif);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonAdminRoleProvider(): array
    {
        return [
            'kepala dinas' => ['kepala_dinas'],
            'staf dinas' => ['staf_dinas'],
            'penyelenggara' => ['penyelenggara'],
            'masyarakat' => ['masyarakat'],
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/akun')->assertRedirect('/login');
    }

    public function test_list_can_be_searched_and_filtered(): void
    {
        $this->createUser('staf_dinas', ['nama_lengkap' => 'Siti Aminah', 'email' => 'siti@agravent.test']);
        $this->createUser('penyelenggara', ['nama_lengkap' => 'Joko Widagdo', 'email' => 'joko@agravent.test']);
        $this->actingAs($this->admin);

        $this->get('/admin/akun')->assertOk()->assertSee(['Siti Aminah', 'Joko Widagdo']);
        $this->get('/admin/akun?cari=SITI')->assertSee('Siti Aminah')->assertDontSee('Joko Widagdo');
        $this->get('/admin/akun?cari=joko@')->assertSee('Joko Widagdo')->assertDontSee('Siti Aminah');
        $this->get('/admin/akun?peran=staf_dinas')->assertSee('Siti Aminah')->assertDontSee('Joko Widagdo');
        $this->get('/admin/akun?cari=siti&peran=penyelenggara')->assertSee('Tidak ada akun yang cocok.');
    }

    public function test_list_pagination_keeps_filters(): void
    {
        User::factory()->count(16)->create();

        $this->actingAs($this->admin)->get('/admin/akun?peran=penyelenggara')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('peran=penyelenggara&amp;page=2', false);
    }

    public function test_admin_can_create_account(): void
    {
        $this->actingAs($this->admin)->get('/admin/akun/tambah')->assertOk();
        $this->post('/admin/akun', $this->validInput(['email' => 'Budi@Agravent.test']))
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('status', 'Akun Budi Santoso berhasil ditambahkan.');

        $user = User::where('email', 'budi@agravent.test')->sole();
        $this->assertTrue(Hash::check('password-awal', $user->password_hash));
        $this->assertAudited('tambah_akun', $user, null, [
            'nama_lengkap' => 'Budi Santoso',
            'email' => 'budi@agravent.test',
            'id_role' => $user->id_role,
            'instansi' => 'Dinas Pariwisata',
            'no_telepon' => '+62 812-3456-789',
            'status_aktif' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidInputProvider')]
    public function test_invalid_input_shows_indonesian_message(array $overrides, string $field, string $message): void
    {
        $this->actingAs($this->admin)->post('/admin/akun', $this->validInput($overrides))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'nama kosong' => [['nama_lengkap' => ''], 'nama_lengkap', 'Nama lengkap wajib diisi.'],
            'nama terlalu panjang' => [['nama_lengkap' => str_repeat('a', 121)], 'nama_lengkap', 'Nama lengkap maksimal 120 karakter.'],
            'format email' => [['email' => 'bukan-email'], 'email', 'Format email tidak valid.'],
            'email terpakai beda huruf besar' => [['email' => 'ADMIN-UJI@agravent.test'], 'email', 'Email sudah digunakan akun lain.'],
            'peran kosong' => [['id_role' => ''], 'id_role', 'Peran wajib dipilih.'],
            'peran tidak ada' => [['id_role' => '999'], 'id_role', 'Peran yang dipilih tidak valid.'],
            'telepon berisi huruf' => [['no_telepon' => '0812abc'], 'no_telepon', 'No. telepon hanya boleh berisi angka, spasi, dan tanda + - ( ).'],
            'password kosong' => [['password' => ''], 'password', 'Kata sandi wajib diisi.'],
            'password pendek' => [['password' => 'pendek', 'password_confirmation' => 'pendek'], 'password', 'Kata sandi minimal 8 karakter.'],
            'konfirmasi berbeda' => [['password_confirmation' => 'lain-sekali'], 'password', 'Konfirmasi kata sandi tidak cocok.'],
        ];
    }

    public function test_admin_can_edit_account_and_role(): void
    {
        $user = $this->createUser('penyelenggara', ['nama_lengkap' => 'Nama Lama', 'instansi' => 'Dinas Pariwisata', 'no_telepon' => '0812']);
        $before = ['nama_lengkap' => 'Nama Lama', 'id_role' => $user->id_role];

        $this->actingAs($this->admin)->get("/admin/akun/{$user->id_user}/edit")->assertOk()->assertSee('Nama Lama');
        $this->put("/admin/akun/{$user->id_user}", $this->validInput(['email' => $user->email, 'no_telepon' => '0812']))
            ->assertRedirect('/admin/akun')
            ->assertSessionHas('status', 'Akun Budi Santoso berhasil diperbarui.');

        $user->refresh();
        $this->assertTrue($user->hasRole('staf_dinas'));
        $this->assertTrue(Hash::check('password', $user->password_hash));
        $this->assertAudited('edit_akun', $user, $before, ['nama_lengkap' => 'Budi Santoso', 'id_role' => $user->id_role]);
    }

    public function test_edit_rejects_email_of_another_account(): void
    {
        $user = $this->createUser();

        $this->actingAs($this->admin)
            ->put("/admin/akun/{$user->id_user}", $this->validInput(['email' => $this->admin->email]))
            ->assertSessionHasErrors(['email' => 'Email sudah digunakan akun lain.']);
    }

    public function test_admin_can_deactivate_and_reactivate_account(): void
    {
        $user = $this->createUser();
        $this->actingAs($this->admin);

        $this->patch("/admin/akun/{$user->id_user}/nonaktifkan")->assertSessionHas('status');
        $this->assertFalse($user->refresh()->status_aktif);
        $this->assertAudited('nonaktifkan_akun', $user, ['status_aktif' => true], ['status_aktif' => false]);

        AuditLog::query()->delete();

        $this->patch("/admin/akun/{$user->id_user}/aktifkan")->assertSessionHas('status');
        $this->assertTrue($user->refresh()->status_aktif);
        $this->assertAudited('aktifkan_akun', $user, ['status_aktif' => false], ['status_aktif' => true]);
    }

    public function test_admin_cannot_lock_out_own_account(): void
    {
        $url = "/admin/akun/{$this->admin->id_user}";
        $this->actingAs($this->admin);

        $this->patch("{$url}/nonaktifkan")->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        $this->put($url, $this->validInput())
            ->assertSessionHasErrors(['id_role' => 'Anda tidak dapat mengubah peran akun Anda sendiri.']);
        $this->put("{$url}/password", ['password' => 'password-baru', 'password_confirmation' => 'password-baru'])
            ->assertRedirect('/ubah-password');

        $this->admin->refresh();
        $this->assertTrue($this->admin->status_aktif);
        $this->assertTrue($this->admin->hasRole('admin'));
        $this->assertTrue(Hash::check('password', $this->admin->password_hash));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_can_reset_password_without_logging_it(): void
    {
        $user = $this->createUser();

        $this->actingAs($this->admin)->put("/admin/akun/{$user->id_user}/password", [
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect('/admin/akun')->assertSessionHas('status');

        $this->assertTrue(Hash::check('password-baru', $user->refresh()->password_hash));
        $this->assertAudited('reset_password', $user, null, null);
    }

    public function test_deactivated_account_is_rejected_on_next_request(): void
    {
        $user = $this->createUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/penyelenggara/dashboard')->assertOk();
        $userSession = session()->all();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->admin)->patch("/admin/akun/{$user->id_user}/nonaktifkan")->assertSessionHas('status');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withSession($userSession)->get('/penyelenggara/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_accounts_cannot_be_deleted(): void
    {
        $user = $this->createUser();

        $this->actingAs($this->admin)->delete("/admin/akun/{$user->id_user}")->assertMethodNotAllowed();
        $this->assertModelExists($user);
    }
}
