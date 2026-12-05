<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Satu berkas bukti capaian indikator pada satu bulan. */
class BuktiCapaian extends Model
{
    protected $table = 'bukti_capaian';

    /** Jenis berkas yang boleh diunggah. */
    public const JENIS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];

    /** Paling banyak berkas per indikator per bulan. */
    public const MAKS_PER_BULAN = 10;

    protected $fillable = ['indikator_id', 'bulan', 'nama_asli', 'jalur', 'ukuran', 'mime', 'diunggah_oleh'];

    protected function casts(): array
    {
        return ['bulan' => 'integer', 'ukuran' => 'integer'];
    }

    protected static function booted(): void
    {
        // Berkas di disk ikut dihapus.
        static::deleted(fn (BuktiCapaian $bukti) => Storage::disk('local')->delete($bukti->jalur));
    }

    /** Batas ukuran satu berkas, dalam KB. */
    public static function maksKb(): int
    {
        return (int) config('ekinerja.bukti_maks_kb', 5120);
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class);
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function ukuranTeks(): string
    {
        return $this->ukuran >= 1048576
            ? number_format($this->ukuran / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($this->ukuran / 1024)).' KB';
    }
}
