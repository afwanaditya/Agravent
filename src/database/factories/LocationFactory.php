<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_lokasi' => 'Lokasi '.fake()->unique()->numerify('######'),
            'alamat' => fake()->streetAddress(),
            'kecamatan' => 'Gondomanan',
            'kapasitas' => fake()->numberBetween(100, 10000),
            'status_aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status_aktif' => false]);
    }
}
