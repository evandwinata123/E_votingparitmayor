<?php

namespace Database\Factories;

use App\Models\Kandidat;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vote>
 */
class VoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kandidat_id' => Kandidat::factory(),
            'ip_address' => fake()->ipv4(),
        ];
    }
}
