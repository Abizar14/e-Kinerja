<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cara lain sebuah nama pegawai dituliskan di data lama. */
class PegawaiAlias extends Model
{
    protected $table = 'pegawai_alias';

    protected $fillable = ['pegawai_id', 'alias', 'alias_norm'];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /** Selalu simpan bentuk normal agar aturan "satu alias satu pemilik" jalan. */
    protected static function booted(): void
    {
        static::saving(function (self $alias) {
            $alias->alias = preg_replace('/\s+/u', ' ', trim((string) $alias->alias)) ?? $alias->alias;
            $alias->alias_norm = Pegawai::normalkan((string) $alias->alias);
        });
    }

    /** Pemilik alias tersebut, bila sudah ada. */
    public static function pemilik(string $alias): ?Pegawai
    {
        return static::where('alias_norm', Pegawai::normalkan($alias))->first()?->pegawai;
    }
}
