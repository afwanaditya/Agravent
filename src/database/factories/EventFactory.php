<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_penyelenggara' => Organizer::factory(),
            'id_kategori' => EventCategory::factory(),
            'id_lokasi' => Location::factory(),
            'created_by' => User::factory(),
            'nama_event' => 'Event '.fake()->unique()->numerify('######'),
            'deskripsi' => fake()->paragraph(),
            'tanggal_mulai' => '2027-05-01',
            'tanggal_selesai' => '2027-05-03',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '17:00',
            'penanggung_jawab' => fake()->name(),
            'status_event' => Event::STATUS_DRAFT,
        ];
    }
}
