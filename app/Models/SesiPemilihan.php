<?php

namespace App\Models;

use Database\Factories\SesiPemilihanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'rt', 'rw', 'start_at', 'end_at', 'status', 'kandidat_ids'])]
class SesiPemilihan extends Model
{
    /** @use HasFactory<SesiPemilihanFactory> */
    use HasFactory;

    /**
     * Status sesi yang tersedia.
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
     * The table does not follow English pluralization.
     *
     * @var string
     */
    protected $table = 'sesi_pemilihan';

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'kandidat_ids' => 'array',
        ];
    }

    /**
     * Daftar paslon yang dapat dicoblos pada sesi ini (dari kolom kandidat_ids).
     * Jika kosong, berarti semua paslon tersedia.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Kandidat>
     */
    public function getKandidatsAttribute(): \Illuminate\Database\Eloquent\Collection
    {
        $ids = array_filter(array_map('intval', $this->kandidat_ids ?? []));

        if (empty($ids)) {
            return Kandidat::query()->orderBy('no_urut')->get();
        }

        return Kandidat::query()->whereIn('id', $ids)->orderBy('no_urut')->get();
    }

    /**
     * Suara yang masuk pada sesi ini.
     *
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Label wilayah sesi, mis. "RT 01 / RW 02" atau "Semua RT di RW 02".
     */
    public function getWilayahLabelAttribute(): string
    {
        $parts = [];
        if ($this->rt !== null && $this->rt !== '') {
            $parts[] = 'RT '.str_pad((string) $this->rt, 2, '0', STR_PAD_LEFT);
        }
        if ($this->rw !== null && $this->rw !== '') {
            $parts[] = 'RW '.str_pad((string) $this->rw, 2, '0', STR_PAD_LEFT);
        }

        return ! empty($parts) ? implode(' / ', $parts) : 'Seluruh Kelurahan';
    }

    /**
     * Apakah sesi ini sedang berlangsung berdasarkan waktu & status.
     */
    public function isActive(?string $at = null): bool
    {
        if ($this->status === 'selesai' || $this->status === 'ditutup') {
            return false;
        }

        $now = $at ? now()->parse($at) : now();

        if ($this->status !== 'dibuka') {
            return false;
        }

        return $now->greaterThanOrEqualTo($this->start_at)
            && $now->lessThanOrEqualTo($this->end_at);
    }

    /**
     * Hitung status real-time untuk tampilan label.
     */
    public function getComputedStatusAttribute(): string
    {
        if ($this->status === 'selesai') {
            return 'selesai';
        }

        if ($this->status === 'ditutup') {
            return 'ditutup';
        }

        if (! $this->start_at || ! $this->end_at) {
            return $this->status === 'dibuka' ? 'dibuka' : $this->status;
        }

        $now = now();

        // 'dibuka' hanya berlaku sesungguhnya saat waktu sekarang berada di
        // dalam jangkauan start_at–end_at. Sebelum waktunya, treated sebagai
        // terjadwal (belum mulai), meski admin telah menandai status dibuka.
        if ($this->status === 'dibuka') {
            if ($now->greaterThanOrEqualTo($this->start_at) && $now->lessThanOrEqualTo($this->end_at)) {
                return 'dibuka';
            }

            return $now->lt($this->start_at) ? 'scheduled' : 'selesai';
        }

        // 'scheduled' tidak otomatis berubah menjadi 'dibuka' saat waktu
        // sudah tiba; admin harus membukanya secara eksplisit melalui action buka.
        if ($now->gt($this->end_at)) {
            return 'selesai';
        }

        return 'scheduled';
    }

    /**
     * Apakah sesi ini berlaku untuk wilayah (RT/RW) seorang warga.
     * RT/RW sesi yang kosong/null berarti berlaku untuk semua.
     */
    public function coversUser(User $user): bool
    {
        return $this->matchesRtRw($user->rt, $user->rw);
    }

    /**
     * Apakah sesi ini berlaku untuk SELURUH KELURAHAN (tanpa batas RT/RW).
     *
     * Sesi kelurahan-wide (rt & rw kosong): semua warga boleh memilih,
     * melihat seluruh calon, dan memilih calon dari RT/RW mana pun.
     */
    public function isKelurahanWide(): bool
    {
        $rt = trim((string) $this->rt);
        $rw = trim((string) $this->rw);

        return $rt === '' && $rw === '';
    }

    /**
     * Cocokkan RT/RW warga dengan RT/RW sesi (kosong = wildcard).
     */
    public function matchesRtRw(?string $rt, ?string $rw): bool
    {
        $normalize = static fn ($v): string => ($v === null || trim((string) $v) === '') ? '' : (ltrim(trim((string) $v), '0') === '' ? '0' : ltrim(trim((string) $v), '0'));

        $sesiRt = $normalize($this->rt);
        $sesiRw = $normalize($this->rw);
        $userRt = $normalize($rt);
        $userRw = $normalize($rw);

        if ($sesiRt !== '') {
            if ($sesiRt !== $userRt) {
                return false;
            }
        }

        if ($sesiRw !== '') {
            if ($sesiRw !== $userRw) {
                return false;
            }
        }

        return true;
    }
}
