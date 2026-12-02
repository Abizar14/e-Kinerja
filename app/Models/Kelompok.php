<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Klaster (K1-K5) dan kelompok lintas klaster (PPI, KP, K3L, UKMP). */
class Kelompok extends Model
{
    protected $table = 'kelompok';

    protected $fillable = ['kode', 'nama', 'jenis', 'urutan'];

    protected $casts = ['urutan' => 'integer'];

    public function indikator(): HasMany
    {
        return $this->hasMany(Indikator::class, 'kelompok_id');
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'kelompok_id');
    }

    /** Nama pendek untuk badge, mis. "K2". */
    public function kodeRingkas(): string
    {
        return $this->kode;
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('kode');
    }
}
