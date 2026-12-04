<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan rapat minilokakarya satu bulan. */
class Minilokakarya extends Model
{
    protected $table = 'minilokakarya';

    protected $fillable = [
        'tahun', 'bulan', 'tanggal_rapat', 'tempat', 'agenda', 'notulen',
        'program_baru', 'kesepakatan', 'diubah_oleh',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'tanggal_rapat' => 'date',
    ];

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
