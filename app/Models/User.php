<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'nik', 'no_kk', 'email', 'password', 'role', 'rt', 'rw', 'alamat', 'foto', 'no_hp', 'verified_at', 'last_active_at', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'status_warga', 'status_verifikasi', 'catatan_verifikasi', 'kelurahan'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const VERIFICATION_PENDING = 'menunggu_verifikasi';

    public const VERIFICATION_VERIFIED = 'terverifikasi';

    public const VERIFICATION_NEEDS_REVISION = 'perlu_diperbaiki';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * URL foto profil (fallback ke avatar inisial bila belum ada foto).
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! empty($this->foto) && Storage::disk('public')->exists($this->foto)) {
            return Storage::url($this->foto);
        }

        return null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'tanggal_lahir' => 'date',
        ];
    }

    /**
     * Restrict a query to warga in the given panitia's RT and RW.
     */
    public function scopeForAssignedArea(Builder $query, User $panitia): Builder
    {
        if ($panitia->role !== 'panitia' || blank($panitia->rt) || blank($panitia->rw)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('role', 'warga')
            ->whereIn('rt', self::areaCodeVariants($panitia->rt))
            ->whereIn('rw', self::areaCodeVariants($panitia->rw));
    }

    /**
     * Restrict a query to warga whose NIK, No. KK, name, and address are complete.
     */
    public function scopeRegistrationComplete(Builder $query): Builder
    {
        foreach (['nik', 'no_kk', 'name', 'alamat'] as $column) {
            $query->whereNotNull($column)->where($column, '<>', '');
        }

        return $query;
    }

    /**
     * Restrict a query to warga missing at least one required registration field.
     */
    public function scopeRegistrationIncomplete(Builder $query): Builder
    {
        return $query->where(function (Builder $incomplete): void {
            foreach (['nik', 'no_kk', 'name', 'alamat'] as $column) {
                $incomplete->orWhereNull($column)->orWhere($column, '');
            }
        });
    }

    /**
     * Whether the required registration fields are complete.
     */
    public function getIsDataCompleteAttribute(): bool
    {
        return filled($this->nik)
            && filled($this->no_kk)
            && filled($this->name)
            && filled($this->alamat);
    }

    /**
     * Return equivalent one-, two-, and three-digit area codes for legacy data.
     *
     * @return array<int, string>
     */
    private static function areaCodeVariants(string $value): array
    {
        $unpad = ltrim($value, '0');
        $unpad = $unpad === '' ? '0' : $unpad;

        return array_values(array_unique([
            $value,
            $unpad,
            str_pad($unpad, 2, '0', STR_PAD_LEFT),
            str_pad($unpad, 3, '0', STR_PAD_LEFT),
        ]));
    }

    /**
     * Get the vote cast by this user (one person, one vote).
     *
     * @return HasOne<Vote, $this>
     */
    public function vote(): HasOne
    {
        return $this->hasOne(Vote::class);
    }

    /**
     * Get all votes cast by this user across sessions.
     *
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Get the RT/RW label such as "RT 02 / RW 04".
     */
    public function getWilayahAttribute(): string
    {
        if ($this->rt === null || $this->rw === null) {
            return '-';
        }

        return 'RT '.$this->rt.' / RW '.$this->rw;
    }

    /**
     * Mask a 16-digit NIK for safe display, e.g. 617101******0001.
     */
    public static function maskNik(?string $nik): string
    {
        if ($nik === null || $nik === '') {
            return '-';
        }

        if (strlen($nik) < 10) {
            return str_repeat('*', strlen($nik));
        }

        return substr($nik, 0, 6)
            .str_repeat('*', strlen($nik) - 10)
            .substr($nik, -4);
    }

    /**
     * Mask a 16-digit No. KK for safe display, e.g. 617101******0001.
     */
    public static function maskNoKk(?string $noKk): string
    {
        if ($noKk === null || $noKk === '') {
            return '-';
        }

        if (strlen($noKk) < 10) {
            return str_repeat('*', strlen($noKk));
        }

        return substr($noKk, 0, 6)
            .str_repeat('*', strlen($noKk) - 10)
            .substr($noKk, -4);
    }

    /**
     * Check if the resident has been verified in the DPT.
     */
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * Check if the resident has already cast their vote.
     */
    public function hasVoted(): bool
    {
        return $this->relationLoaded('vote') ? $this->vote !== null : $this->vote()->exists();
    }

    /**
     * Check if the resident has already cast their vote in a specific session.
     */
    public function hasVotedInSession(?int $sesiId): bool
    {
        if ($sesiId === null) {
            return $this->hasVoted();
        }

        return $this->votes()->where('sesi_pemilihan_id', $sesiId)->exists();
    }
}
