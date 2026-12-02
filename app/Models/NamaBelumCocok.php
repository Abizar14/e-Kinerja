<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nama dari data lama yang belum dikenali sebagai pegawai mana pun. */
class NamaBelumCocok extends Model
{
    protected $table = 'nama_belum_cocok';

    protected $fillable = [
        'alias', 'keterangan', 'sumber', 'pegawai_id',
        'selesai', 'diselesaikan_oleh', 'diselesaikan_pada',
    ];

    protected $casts = [
        'selesai' => 'boolean',
        'diselesaikan_pada' => 'datetime',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh');
    }

    public function scopeBelumSelesai(Builder $query): Builder
    {
        return $query->where('selesai', false);
    }
}
