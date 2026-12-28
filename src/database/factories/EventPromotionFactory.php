<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventPromotion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventPromotion>
 */
class EventPromotionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_event' => Event::factory(),
            'updated_by' => User::factory(),
            'judul_promosi' => 'Promosi '.fake()->unique()->numerify('######'),
            'deskripsi_publik' => fake()->paragraph(),
            'poster_path' => null,
            'info_pelaksanaan' => fake()->sentence(),
            'status_publikasi' => EventPromotion::STATUS_DRAFT,
            'tanggal_publikasi' => null,
        ];
    }

    public function live(): static
    {
        return $this->state(fn (): array => [
            'status_publikasi' => EventPromotion::STATUS_LIVE,
            'tanggal_publikasi' => now(),
        ]);
    }
}
