<?php

namespace Database\Factories;

use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organizer>
 */
class OrganizerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_user' => User::factory(),
            'nama_organisasi' => 'Organisasi '.fake()->unique()->numerify('######'),
            'jenis_penyelenggara' => 'Komunitas',
            'nama_pic' => fake()->name(),
            'kontak_pic' => '081200000000',
            'status_verifikasi' => Organizer::STATUS_VERIFIED,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status_verifikasi' => Organizer::STATUS_INACTIVE]);
    }
}
