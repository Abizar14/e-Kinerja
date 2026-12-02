<?php

namespace App\Models;

use App\Casts\AngkaIndonesia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Angka bulanan SPM dari data lama.
 * Belum ditampilkan di Fase 0; disiapkan untuk Fase 1.
 */
class CapaianAwal extends Model
{
    protected $table = 'capaian_awal';

    protected $fillable = ['indikator_id', 'bulan', 'nilai', 'sumber'];

    protected $casts = [
        'bulan' => 'integer',
        'nilai' => AngkaIndonesia::class,
    ];

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'indikator_id');
    }
}
