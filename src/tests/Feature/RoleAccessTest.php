<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-03')]
class RoleAccessTest extends AuthTestCase
{
    private const DASHBOARDS = [
        'admin' => '/admin/dashboard',
        'kepala_dinas' => '/kepala-dinas/dashboard',
        'staf_dinas' => '/staf-dinas/dashboard',
        'penyelenggara' => '/penyelenggara/dashboard',
        'masyarakat' => '/masyarakat/dashboard',
    ];

    #[DataProvider('roleProvider')]
    public function test_user_lands_on_own_dashboard_and_is_denied_others(string $role, string $menuLabel): void
    {
        $user = $this->createUser($role);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(self::DASHBOARDS[$role]);
        $this->get('/dashboard')->assertRedirect(self::DASHBOARDS[$role]);

        foreach (self::DASHBOARDS as $dashboardRole => $url) {
            if ($dashboardRole === $role) {
                $this->get($url)->assertOk()->assertSee($menuLabel);
            } else {
                $this->get($url)->assertForbidden();
            }
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function roleProvider(): array
    {
        return [
            'admin' => ['admin', 'Kelola Akun'],
            'kepala dinas' => ['kepala_dinas', 'Persetujuan Izin'],
            'staf dinas' => ['staf_dinas', 'Verifikasi Izin'],
            'penyelenggara' => ['penyelenggara', 'Event Saya'],
            'masyarakat' => ['masyarakat', 'Jelajahi Event'],
        ];
    }

    public function test_role_middleware_accepts_multiple_roles(): void
    {
        Route::middleware(['web', 'auth', 'role:staf_dinas,kepala_dinas'])->get('/uji-peran', fn () => 'ok');

        $this->actingAs($this->createUser('staf_dinas'))->get('/uji-peran')->assertOk();
        $this->actingAs($this->createUser('kepala_dinas'))->get('/uji-peran')->assertOk();
        $this->actingAs($this->createUser('admin'))->get('/uji-peran')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (self::DASHBOARDS as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }
}
