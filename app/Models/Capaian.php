<?php

namespace App\Models;

use App\Casts\AngkaIndonesia;
use App\Support\Bulan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Angka capaian satu indikator pada satu bulan.
 *
 * Cara menghitung "nilai" berbeda menurut tipe indikatornya:
 * - rasio_bulanan      : pembilang dibagi penyebut, dikali 100 (persen bulan itu)
 * - kumulatif_sasaran  : jumlah layanan bulan itu saja, persennya dihitung di rekap
 * - skor               : angka skor diisi langsung
 */
class Capaian extends Model
{
    protected $table = 'capaian';

    protected $fillable = [
        'indikator_id', 'bulan', 'pembilang', 'penyebut', 'nilai',
        'analisa', 'rtl', 'status', 'terkunci',
        'diisi_oleh', 'diisi_pada', 'diverifikasi_oleh', 'diverifikasi_pada',
        'catatan_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'pembilang' => AngkaIndonesia::class,
            'penyebut' => AngkaIndonesia::class,
            'nilai' => AngkaIndonesia::class,
            'terkunci' => 'boolean',
            'diisi_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class);
    }

    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Hitung "nilai" dari angka mentah, sesuai tipe indikatornya.
     * Dipanggil sebelum menyimpan.
     */
    public function hitungNilai(Indikator $indikator): void
    {
        if ($indikator->tipe_input === 'rasio_bulanan') {
            // Penyebut nol tidak boleh dibagi; nilainya dibiarkan kosong.
            $this->nilai = ($this->penyebut === null || (float) $this->penyebut == 0.0)
                ? null
                : round(((float) $this->pembilang / (float) $this->penyebut) * 100, 2);

            return;
        }

        if ($indikator->tipe_input === 'kumulatif_sasaran') {
            // Yang disimpan adalah jumlah layanan bulan itu saja.
            $this->nilai = $this->pembilang;

            return;
        }

        // Tipe skor: angkanya sudah diisi langsung pada kolom nilai.
    }

    /** Apakah bulan ini sudah terisi angkanya. */
    public function terisi(): bool
    {
        return $this->nilai !== null || $this->pembilang !== null;
    }

    public function namaBulan(): string
    {
        return Bulan::nama((int) $this->bulan);
    }

    public function sudahTerverifikasi(): bool
    {
        return $this->status === 'terverifikasi';
    }

    /**
     * Wajib analisa dan rencana tindak lanjut: angkanya ada dan belum
     * mencapai target. Indikator kumulatif (SPM) tidak dinilai per bulan.
     */
    public function wajibAnalisa(Indikator $indikator): bool
    {
        if ($indikator->tipe_input === 'kumulatif_sasaran' || $this->nilai === null) {
            return false;
        }

        return \App\Support\Rekap::tercapai($indikator, (float) $this->nilai) === false;
    }

    /** Di bawah target tetapi analisa atau RTL belum diisi. */
    public function analisaBelumLengkap(Indikator $indikator): bool
    {
        return $this->wajibAnalisa($indikator) && (blank($this->analisa) || blank($this->rtl));
    }

    /** Dikembalikan Tim Mutu ke PJ untuk diperbaiki. */
    public function dikembalikan(): bool
    {
        return $this->status === 'draf' && filled($this->catatan_verifikasi);
    }

    /** Baris yang sudah diverifikasi atau dikunci tidak boleh diubah PJ. */
    public function bolehDiubahPj(): bool
    {
        return ! $this->terkunci && $this->status !== 'terverifikasi';
    }

    public function scopeBulan($query, int $bulan)
    {
        return $query->where('bulan', $bulan);
    }
}
