<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['auth.timebox_duration' => 0]);
        $this->seed(RoleSeeder::class);
    }

    /**
     * Berganti user dengan sesi baru, seperti login dari browser lain.
     */
    protected function switchTo(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createUser(string $role = 'penyelenggara', array $attributes = []): User
    {
        return User::factory()->create([
            'id_role' => Role::where('nama_role', $role)->value('id_role'),
            ...$attributes,
        ]);
    }
}
