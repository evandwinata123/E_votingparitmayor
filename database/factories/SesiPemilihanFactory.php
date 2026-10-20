<?php

namespace Database\Factories;

use App\Models\SesiPemilihan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SesiPemilihan>
 */
class SesiPemilihanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addHour();

        return [
            'nama' => 'Sesi '.fake()->unique()->numberBetween(1, 9999),
            'rt' => null,
            'rw' => null,
            'start_at' => $start,
            'end_at' => (clone $start)->addHours(6),
            'status' => 'scheduled',
            'kandidat_ids' => null,
        ];
    }

    /**
     * Sesi yang sedang dibuka (aktif sekarang).
     */
    public function dibuka(): static
    {
        return $this->state(fn (): array => [
            'status' => 'dibuka',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(6),
        ]);
    }

    /**
     * Sesi untuk RT/RW tertentu.
     */
    public function untukWilayah(string $rt, string $rw): static
    {
        return $this->state(fn (): array => [
            'nama' => "Ketua RT {$rt} / RW {$rw}",
            'rt' => $rt,
            'rw' => $rw,
        ]);
    }
}
