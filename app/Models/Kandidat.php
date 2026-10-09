<?php

namespace App\Models;

use Database\Factories\KandidatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['no_urut', 'nama_ketua', 'nama_wakil', 'alamat', 'rt', 'rw', 'visi_misi', 'foto'])]
class Kandidat extends Model
{
    /** @use HasFactory<KandidatFactory> */
    use HasFactory;

    /**
     * The table does not follow English pluralization ("kandidat" is already
     * plural-ish in Indonesian context, no trailing "s" is added).
     *
     * @var string
     */
    protected $table = 'kandidat';

    /**
     * Get the votes cast for this candidate.
     *
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Get a short display label such as "1. Ahmad - Budi".
     */
    public function getLabelAttribute(): string
    {
        return $this->no_urut.'. '.$this->nama_ketua.' - '.$this->nama_wakil;
    }

    /**
     * Get candidate's RT/RW label, e.g. "RT 01 / RW 02".
     */
    public function getWilayahAttribute(): string
    {
        if ($this->rt === null || $this->rw === null) {
            return '-';
        }

        return 'RT '.$this->rt.' / RW '.$this->rw;
    }

    /**
     * Get the URL for the candidate photo or null if none uploaded.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (empty($this->foto)) {
            return null;
        }

        if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
            return $this->foto;
        }

        return asset('storage/'.ltrim($this->foto, '/'));
    }
}
