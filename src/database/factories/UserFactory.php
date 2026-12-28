<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_role' => Role::where('nama_role', 'penyelenggara')->value('id_role'),
            'nama_lengkap' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => 'password',
            'no_telepon' => fake()->phoneNumber(),
            'instansi' => fake()->company(),
            'status_aktif' => true,
        ];
    }
}
