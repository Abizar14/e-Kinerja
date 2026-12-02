<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Pegawai puskesmas. Tidak pernah menyimpan data pasien. */
class Pegawai extends Model
{
    protected $table = 'pegawai';

    protected $fillable = [
        'nama', 'nip', 'profesi', 'jabatan', 'kelompok_id', 'aktif', 'catatan',
    ];

    protected $casts = ['aktif' => 'boolean'];

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function alias(): HasMany
    {
        return $this->hasMany(PegawaiAlias::class, 'pegawai_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'pegawai_id');
    }

    public function indikator(): BelongsToMany
    {
        return $this->belongsToMany(Indikator::class, 'indikator_pj', 'pegawai_id', 'indikator_id');
    }

    public function lokasi(): BelongsToMany
    {
        return $this->belongsToMany(Lokasi::class, 'lokasi_pembina', 'pegawai_id', 'lokasi_id');
    }

    /** Bentuk alias yang dipakai untuk pencocokan: huruf kecil, spasi rapat. */
    public static function normalkan(string $teks): string
    {
        $rapat = preg_replace('/\s+/u', ' ', trim($teks)) ?? trim($teks);

        return mb_strtolower($rapat);
    }

    /** Cari pegawai berdasarkan nama persis atau salah satu aliasnya. */
    public static function cocokkanNama(?string $nama): ?self
    {
        if ($nama === null || trim($nama) === '') {
            return null;
        }

        $norm = self::normalkan($nama);

        $lewatAlias = PegawaiAlias::where('alias_norm', $norm)->first();
        if ($lewatAlias) {
            return $lewatAlias->pegawai;
        }

        // Jalur cepat: nama tertulis persis sama.
        $persis = static::where('nama', trim($nama))->first();
        if ($persis) {
            return $persis;
        }

        // Jalur terakhir: bandingkan dalam bentuk normal (beda huruf besar/kecil).
        return static::query()
            ->get(['id', 'nama'])
            ->first(fn (self $p) => self::normalkan($p->nama) === $norm)
            ?->fresh();
    }

    /** Pencarian berdasarkan nama, NIP, atau alias. */
    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);

        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $q->where('nama', 'like', "%{$kata}%")
                ->orWhere('nip', 'like', "%{$kata}%")
                ->orWhereHas('alias', function (Builder $a) use ($kata) {
                    $a->where('alias_norm', 'like', '%'.self::normalkan($kata).'%');
                });
        });
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function punyaAkun(): bool
    {
        return $this->user !== null;
    }
}
