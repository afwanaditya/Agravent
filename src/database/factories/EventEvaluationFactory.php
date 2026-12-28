<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventEvaluation>
 */
class EventEvaluationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_event' => Event::factory(),
            'submitted_by' => User::factory(),
            'sumber_data' => 'Survei pengunjung',
            'periode_pengumpulan' => '1-3 November 2026',
            'status_validasi' => EventEvaluation::STATUS_PENDING,
        ];
    }
}
