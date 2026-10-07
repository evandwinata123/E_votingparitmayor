<?php

namespace Database\Factories;

use App\Models\Kandidat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kandidat>
 */
class KandidatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'no_urut' => fake()->unique()->numberBetween(1, 99),
            'nama_ketua' => fake()->name(),
            'nama_wakil' => fake()->name(),
            'visi_misi' => fake()->sentence(12),
            'foto' => null,
        ];
    }
}
