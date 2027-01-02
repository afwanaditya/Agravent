<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-01')]
class AuthenticationTest extends AuthTestCase
{
    public function test_login_page_is_displayed(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Agravent');
    }

    public function test_successful_login_records_last_login_time(): void
    {
        $this->freezeSecond();
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(now()->equalTo($user->refresh()->terakhir_login));
    }

    public function test_all_login_failures_show_the_same_message(): void
    {
        $activeUser = $this->createUser();
        $inactiveUser = $this->createUser(attributes: ['status_aktif' => false]);

        $failedCredentials = [
            ['email' => $activeUser->email, 'password' => 'salah'],
            ['email' => 'tidak-terdaftar@agravent.test', 'password' => 'password'],
            ['email' => $inactiveUser->email, 'password' => 'password'],
        ];

        foreach ($failedCredentials as $credentials) {
            $this->post('/login', $credentials)
                ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
            $this->assertGuest();
        }

        $this->assertNull($inactiveUser->refresh()->terakhir_login);
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = $this->createUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->createUser())->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_session_ends_when_account_is_deactivated(): void
    {
        $user = $this->createUser();
        $this->actingAs($user)->get('/penyelenggara/dashboard')->assertOk();

        $user->update(['status_aktif' => false]);

        $this->get('/penyelenggara/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
}
