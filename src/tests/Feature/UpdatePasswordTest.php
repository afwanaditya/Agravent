<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\AuthTestCase;

#[Group('KF-01')]
class UpdatePasswordTest extends AuthTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/ubah-password')->assertRedirect('/login');
        $this->put('/ubah-password')->assertRedirect('/login');
    }

    public function test_user_can_change_password_and_stays_logged_in(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get('/ubah-password')->assertOk();
        $this->put('/ubah-password', [
            'password_lama' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasNoErrors()->assertRedirect('/ubah-password');

        $this->assertTrue(Hash::check('password-baru', $user->refresh()->password_hash));
        $this->get('/ubah-password')->assertOk();
    }

    public function test_session_ends_when_password_is_changed_elsewhere(): void
    {
        $user = $this->createUser();
        $this->actingAs($user)->get('/ubah-password')->assertOk();

        $user->update(['password_hash' => 'diganti-dari-perangkat-lain']);

        $this->get('/ubah-password')->assertRedirect('/login');
    }

    #[DataProvider('invalidInputProvider')]
    public function test_invalid_input_is_rejected(string $currentPassword, string $newPassword, string $confirmation, string $errorField): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->put('/ubah-password', [
            'password_lama' => $currentPassword,
            'password' => $newPassword,
            'password_confirmation' => $confirmation,
        ])->assertSessionHasErrors($errorField);

        $this->assertTrue(Hash::check('password', $user->refresh()->password_hash));
    }

    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'password lama kosong' => ['', 'password-baru', 'password-baru', 'password_lama'],
            'password lama salah' => ['salah', 'password-baru', 'password-baru', 'password_lama'],
            'password baru terlalu pendek' => ['password', 'pendek', 'pendek', 'password'],
            'password baru sama dengan lama' => ['password', 'password', 'password', 'password'],
            'konfirmasi berbeda' => ['password', 'password-baru', 'password-lain', 'password'],
        ];
    }
}
