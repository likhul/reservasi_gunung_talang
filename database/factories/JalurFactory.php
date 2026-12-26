<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Jalur>
 */
class JalurFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_jalur' => fake()->unique()->words(2, true),
            'kuota_maksimal_per_hari' => 100,
            'deskripsi' => fake()->sentence(),
        ];
    }
}
