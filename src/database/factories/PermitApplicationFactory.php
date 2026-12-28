<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\PermitApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PermitApplication>
 */
class PermitApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_event' => Event::factory(),
            'submitted_by' => fn (array $attributes): int => Event::find($attributes['id_event'])->organizer->id_user,
            'nomor_pengajuan' => fake()->unique()->numerify('UJI-######'),
            'tanggal_pengajuan' => now(),
            'status_izin' => PermitApplication::STATUS_SUBMITTED,
        ];
    }
}
