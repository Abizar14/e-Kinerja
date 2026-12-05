<?php

namespace App\Models;

use App\Casts\AngkaIndonesia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Indikator kinerja: SPM, PKP, indikator mutu, dan INM. */
class Indikator extends Model
{
    protected $table = 'indikator';

    public const LABEL = ['SPM', 'PKP', 'MUTU', 'INM'];

    public const TIPE = ['rasio_bulanan', 'kumulatif_sasaran', 'skor'];

    /** Tingkat skor yang sah untuk indikator bertipe skor (PKP Klaster 1). */
    public const SKOR = [0, 4, 7, 10];

    public const STATUS = ['draf', 'diusulkan', 'ditetapkan'];

    /** Kolom yang bila diubah membuat indikator yang sudah ditetapkan perlu ditetapkan lagi. */
    public const KOLOM_PENTING = ['kode', 'nama', 'tipe_input', 'target', 'operator', 'sifat', 'penyebut_tetap'];

    public const SIFAT = ['bulanan', 'kumulatif'];

    protected $fillable = [
        'tahun', 'kode', 'nama', 'definisi', 'kelompok_id', 'jenis_pelayanan',
        'tipe_input', 'satuan', 'pembilang_ket', 'penyebut_ket', 'penyebut_tetap', 'target', 'operator', 'sifat', 'boleh_lebih_100', 'ya_tidak',
        'sasaran_riil', 'sasaran_dkk', 'profil', 'tingkat_mutu',
        'status', 'ditetapkan_oleh', 'ditetapkan_pada', 'catatan_status',
        'urutan', 'aktif',
        'pkp_jalur', 'pkp_hitung', 'pkp_sasaran', 'pkp_target', 'pkp_target_abs', 'pkp_urutan',
        'skor_skala',
    ];

    /** Cara menghitung capaian setahun pada PKP, mengikuti rumus Excel. */
    public const PKP_HITUNG = ['jumlah', 'rata12', 'terakhir', 'persen'];

    protected $casts = [
        'tahun' => 'integer',
        'target' => AngkaIndonesia::class,
        'sasaran_riil' => AngkaIndonesia::class,
        'sasaran_dkk' => AngkaIndonesia::class,
        'penyebut_tetap' => AngkaIndonesia::class,
        'pkp_jalur' => 'array',
        'pkp_sasaran' => AngkaIndonesia::class,
        'pkp_target' => AngkaIndonesia::class,
        'pkp_target_abs' => AngkaIndonesia::class,
        'pkp_urutan' => 'integer',
        'skor_skala' => 'array',
        'profil' => 'boolean',
        'boleh_lebih_100' => 'boolean',
        'ya_tidak' => 'boolean',
        'aktif' => 'boolean',
        'urutan' => 'integer',
        'ditetapkan_pada' => 'datetime',
    ];

    // ------------------------------------------------------------------
    // Relasi
    // ------------------------------------------------------------------

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function penetap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    public function pj(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'indikator_pj', 'indikator_id', 'pegawai_id');
    }

    public function capaianAwal(): HasMany
    {
        return $this->hasMany(CapaianAwal::class, 'indikator_id');
    }

    // ------------------------------------------------------------------
    // Label (SPM / PKP / MUTU / INM)
    // ------------------------------------------------------------------

    public function daftarLabel(): array
    {
        return DB::table('indikator_label')
            ->where('indikator_id', $this->id)
            ->pluck('label')
            ->all();
    }

    public function punyaLabel(string $label): bool
    {
        return in_array($label, $this->daftarLabel(), true);
    }

    public function aturLabel(array $label): void
    {
        $sah = array_values(array_unique(array_intersect($label, self::LABEL)));

        DB::table('indikator_label')->where('indikator_id', $this->id)->delete();

        foreach ($sah as $satu) {
            DB::table('indikator_label')->insert(['indikator_id' => $this->id, 'label' => $satu]);
        }
    }

    // ------------------------------------------------------------------
    // Tampilan
    // ------------------------------------------------------------------

    /**
     * Target yang mudah dibaca. Arah "semakin kecil semakin baik" ditulis
     * sebagai batas maksimal (PRD F0.4 jenis "batas_maks"), mis. "maks. 2%".
     */
    public function teksTarget(): string
    {
        if ($this->target === null) {
            return '-';
        }

        $angka = \App\Support\Angka::format($this->target).(($this->satuan === '%' || $this->tipe_input === 'kumulatif_sasaran') ? '%' : '');

        return $this->operator === '<=' ? 'maks. '.$angka : '≥ '.$angka;
    }

    public function tipeNama(): string
    {
        return match ($this->tipe_input) {
            'rasio_bulanan' => 'Rasio bulanan',
            'kumulatif_sasaran' => 'Kumulatif terhadap sasaran',
            'skor' => 'Skor 0/4/7/10',
            default => (string) $this->tipe_input,
        };
    }

    public function statusNama(): string
    {
        return match ($this->status) {
            'draf' => 'Draf',
            'diusulkan' => 'Diusulkan',
            'ditetapkan' => 'Ditetapkan',
            default => (string) $this->status,
        };
    }

    /** Tipe yang memakai pembilang dan penyebut. */
    public function pakaiPembilang(): bool
    {
        return in_array($this->tipe_input, ['rasio_bulanan', 'kumulatif_sasaran'], true);
    }

    public function pakaiSasaran(): bool
    {
        return $this->tipe_input === 'kumulatif_sasaran';
    }

    /** Target wajib diisi sebelum indikator dapat ditetapkan, kecuali tipe skor. */
    public function targetWajib(): bool
    {
        return $this->tipe_input !== 'skor';
    }

    // ------------------------------------------------------------------
    // Scope pencarian dan penyaringan
    // ------------------------------------------------------------------

    public function scopeTahun(Builder $query, ?int $tahun): Builder
    {
        return $tahun ? $query->where('tahun', $tahun) : $query;
    }

    public function scopeLabel(Builder $query, ?string $label): Builder
    {
        if (! $label || ! in_array($label, self::LABEL, true)) {
            return $query;
        }

        return $query->whereIn('id', DB::table('indikator_label')->where('label', $label)->pluck('indikator_id'));
    }

    public function scopeCari(Builder $query, ?string $kata): Builder
    {
        $kata = trim((string) $kata);

        if ($kata === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($kata) {
            $q->where('kode', 'like', "%{$kata}%")
                ->orWhere('nama', 'like', "%{$kata}%")
                ->orWhere('jenis_pelayanan', 'like', "%{$kata}%")
                // Letak di PKP (klaster, variabel, sub-variabel), mis. "ibu dan anak".
                ->orWhere('pkp_jalur', 'like', '%'.trim(json_encode($kata), '"').'%');
        });
    }

    public function scopeTanpaPj(Builder $query): Builder
    {
        return $query->whereDoesntHave('pj');
    }

    public function scopeTanpaTarget(Builder $query): Builder
    {
        return $query->whereNull('target')->where('tipe_input', '!=', 'skor');
    }

    public function scopeTanpaSasaran(Builder $query): Builder
    {
        return $query->where('tipe_input', 'kumulatif_sasaran')
            ->whereNull('sasaran_riil')
            ->whereNull('sasaran_dkk');
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('kode');
    }

    /**
     * Pilihan skor beserta keterangannya: [0 => 'Tidak ada', 4 => ..., ...].
     * Tingkat yang tidak dipakai di Excel (keterangan kosong) tidak ditawarkan,
     * kecuali skalanya belum diisi sama sekali.
     */
    public function pilihanSkor(): array
    {
        $skala = is_array($this->skor_skala) ? $this->skor_skala : [];
        $pilihan = [];

        foreach (self::SKOR as $skor) {
            $teks = trim((string) ($skala[$skor] ?? $skala[(string) $skor] ?? ''));
            if ($teks !== '' || $skala === []) {
                $pilihan[$skor] = $teks;
            }
        }

        return $pilihan;
    }
}
