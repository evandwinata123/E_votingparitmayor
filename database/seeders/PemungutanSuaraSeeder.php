<?php

namespace Database\Seeders;

use App\Models\Kandidat;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PemungutanSuaraSeeder extends Seeder
{
    /**
     * Seed today's votes: varied participation per RT/RW, a morning peak
     * between 08.00-11.00 WIB, and a 44/33/23 split across the paslon.
     */
    public function run(): void
    {
        if (Vote::query()->exists()) {
            return;
        }

        $kandidat = Kandidat::query()->orderBy('no_urut')->get();

        if ($kandidat->count() < 3) {
            return;
        }

        $warga = User::query()
            ->where('role', 'warga')
            ->whereNotNull('rt')
            ->orderBy('id')
            ->get();

        if ($warga->isEmpty()) {
            return;
        }

        // Participation target per RT/RW (12 neighborhoods, ordered by RT).
        $participationRates = [0.95, 0.90, 0.85, 0.80, 0.75, 0.70, 0.65, 0.60, 0.55, 0.70, 0.50, 0.45];

        $voters = $warga
            ->groupBy(fn (User $user) => $user->rt.'/'.$user->rw)
            ->values()
            ->flatMap(function ($group, $groupIndex) use ($participationRates) {
                $rate = $participationRates[$groupIndex % count($participationRates)];

                return $group->take((int) round($group->count() * $rate))->values();
            });

        $total = $voters->count();

        if ($total === 0) {
            return;
        }

        // Hourly shape: quiet at 07.00, peak 08.00-11.00, tapering into the evening.
        $hourWeights = [7 => 1, 8 => 6, 9 => 12, 10 => 14, 11 => 13, 12 => 10, 13 => 7, 14 => 4, 15 => 5, 16 => 4, 17 => 3, 18 => 2, 19 => 1];

        // Only seed hours that have already passed on the voting day so no
        // demo vote carries a future timestamp.
        $votingDay = Vote::votingDay();
        $lastHour = $votingDay->format('Y-m-d') === now()->format('Y-m-d')
            ? min(19, max(now()->hour, 8))
            : 19;

        $hours = [];
        foreach ($hourWeights as $hour => $weight) {
            if ($hour > $lastHour) {
                break;
            }

            for ($slot = 0; $slot < $weight; $slot++) {
                $hours[] = $hour;
            }
        }

        // Paslon vote shares: 44% / 33% / 23%.
        $shares = [0.44, 0.77];

        foreach ($voters->values() as $index => $voter) {
            $hour = $hours[(int) floor($index * count($hours) / $total)];
            $plannedAt = Carbon::parse($votingDay->format('Y-m-d'))
                ->setTime($hour, ($index * 17) % 60, ($index * 11) % 60);

            if ($plannedAt->isFuture()) {
                $plannedAt = now()->subSeconds((($index * 37) % 5000) + 45);
            }

            $ratio = $index / $total;
            $kandidatIndex = $ratio < $shares[0] ? 0 : ($ratio < $shares[1] ? 1 : 2);

            Vote::query()->create([
                'user_id' => $voter->id,
                'kandidat_id' => $kandidat[$kandidatIndex]->id,
                'ip_address' => sprintf('182.253.%d.%d', ($index * 7) % 255, ($index * 13) % 255),
                'created_at' => $plannedAt,
                'updated_at' => $plannedAt,
            ]);
        }
    }
}
