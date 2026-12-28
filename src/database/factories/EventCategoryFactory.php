<?php

namespace Database\Factories;

use App\Models\EventCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventCategory>
 */
class EventCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_kategori' => 'Kategori '.fake()->unique()->numerify('######'),
            'deskripsi' => fake()->sentence(),
            'status_aktif' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status_aktif' => false]);
    }
}
