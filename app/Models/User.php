<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'nik', 'no_kk', 'email', 'password', 'role', 'rt', 'rw', 'alamat', 'foto', 'no_hp', 'verified_at', 'last_active_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * URL foto profil (fallback ke avatar inisial bila belum ada foto).
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (! empty($this->foto) && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->foto)) {
            return \Illuminate\Support\Facades\Storage::url($this->foto);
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
        ];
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
