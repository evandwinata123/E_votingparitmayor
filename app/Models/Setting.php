<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * The voting session statuses used across the application.
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        'dibuka' => 'Dibuka',
        'ditutup' => 'Ditutup Sementara',
        'selesai' => 'Selesai',
    ];

    /**
     * Get a setting value by key with an optional fallback.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    /**
     * Persist a setting value by key.
     */
    public static function setValue(string $key, ?string $value): static
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        return static::query()->where('key', $key)->firstOrFail();
    }

    /**
     * Get the current voting session status (one of STATUSES keys).
     */
    public static function votingStatus(): string
    {
        $status = static::getValue('voting_status', 'ditutup');

        return array_key_exists($status, self::STATUSES) ? $status : 'ditutup';
    }

    /**
     * Get the human-readable label for the current voting session status.
     */
    public static function votingStatusLabel(): string
    {
        return self::STATUSES[static::votingStatus()];
    }
}
