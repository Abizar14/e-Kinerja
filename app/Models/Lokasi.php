<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Posyandu dan lokasi kegiatan lain. */
class Lokasi extends Model
{
    protected $table = 'lokasi';

    protected $fillable = ['nama', 'jenis', 'kelurahan', 'aktif', 'catatan'];

    protected $casts = ['aktif' => 'boolean'];

    public function pembina(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'lokasi_pembina', 'lokasi_id', 'pegawai_id');
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);

        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $q->where('nama', 'like', "%{$kata}%")
                ->orWhere('kelurahan', 'like', "%{$kata}%")
                ->orWhere('jenis', 'like', "%{$kata}%");
        });
    }

    public function scopeTanpaKelurahan(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('kelurahan')->orWhere('kelurahan', '');
        });
    }
}
