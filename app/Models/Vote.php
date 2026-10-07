<?php

namespace App\Models;

use Database\Factories\VoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'kandidat_id', 'ip_address'])]
class Vote extends Model
{
    /** @use HasFactory<VoteFactory> */
    use HasFactory;

    /**
     * Get the voter who cast this vote.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the candidate this vote was cast for.
     *
     * @return BelongsTo<Kandidat, $this>
     */
    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(Kandidat::class);
    }

    /**
     * Get the day the voting session is considered to run on.
     *
     * Voting hours start at 07.00 WIB, so before that the "voting day"
     * is still yesterday (useful for early-morning seeds and reports).
     */
    public static function votingDay(): \DateTimeInterface
    {
        return now()->hour >= 7
            ? now()->startOfDay()
            : now()->subDay()->startOfDay();
    }

    /**
     * Get the vote totals for the current voting day grouped by hour.
     *
     * Grouping happens in PHP so the query stays portable across
     * MySQL (production) and SQLite (test suite).
     *
     * @param  array<int, int>  $hours  Hours to include, e.g. [7, 8, ..., 19]
     * @return array<int, int> Map of hour => vote count, e.g. [7 => 2, 8 => 15]
     */
    public static function countsPerHourToday(array $hours): array
    {
        $counts = array_fill_keys($hours, 0);

        $day = static::votingDay();

        static::query()
            ->whereBetween('created_at', [
                $day->format('Y-m-d').' 00:00:00',
                $day->format('Y-m-d').' 23:59:59',
            ])
            ->pluck('created_at')
            ->each(function ($createdAt) use (&$counts): void {
                $hour = (int) $createdAt->format('G');

                if (array_key_exists($hour, $counts)) {
                    $counts[$hour]++;
                }
            });

        return $counts;
    }
}
