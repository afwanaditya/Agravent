<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserGuide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserGuide>
 */
class UserGuideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_role' => null,
            'updated_by' => User::factory(),
            'judul_panduan' => 'Panduan '.fake()->unique()->numerify('######'),
            'konten_file' => 'panduan/'.fake()->uuid().'.pdf',
            'versi' => '1.0',
        ];
    }
}
