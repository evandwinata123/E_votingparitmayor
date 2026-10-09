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
        'scheduled' => 'Belum Dimulai (Terjadwal)',
        'dibuka' => 'Sedang Berlangsung (Aktif)',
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

    /**
     * Get the voting start datetime (Carbon or string).
     */
    public static function votingStartAt(): string
    {
        return static::getValue('voting_start_at') ?? now()->format('Y-m-d').' 07:00:00';
    }

    /**
     * Get the voting end datetime (Carbon or string).
     */
    public static function votingEndAt(): string
    {
        return static::getValue('voting_end_at') ?? now()->format('Y-m-d').' 16:00:00';
    }

    /**
     * Get the election title.
     */
    public static function votingTitle(): string
    {
        return static::getValue('voting_title') ?? 'Pemilihan Ketua RT/RW Kelurahan Parit Mayor';
    }

    /**
     * Get the election type.
     */
    public static function votingType(): string
    {
        return static::getValue('voting_type') ?? 'rt_rw';
    }

    /**
     * Get the election timezone.
     */
    public static function votingTimezone(): string
    {
        return static::getValue('voting_timezone') ?? 'WIB (UTC+7)';
    }
}
