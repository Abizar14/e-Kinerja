<?php

namespace App\Models;

use App\Support\Bulan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan rapat minilokakarya satu bulan.
 *
 * "bulan" adalah bulan data yang dibahas (mis. November). Rapatnya sendiri
 * biasanya diadakan awal bulan berikutnya (Desember); lihat bulanRapat().
 */
class Minilokakarya extends Model
{
    protected $table = 'minilokakarya';

    protected $fillable = [
        'tahun', 'bulan', 'tanggal_rapat', 'jam_mulai', 'jam_selesai', 'tempat',
        'nomor_surat', 'tanggal_surat', 'agenda', 'notulen', 'program_baru',
        'kesepakatan', 'diubah_oleh',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'tanggal_rapat' => 'date',
        'tanggal_surat' => 'date',
    ];

    /**
     * Templat agenda lokmin bulanan, satu baris per acara:
     * "Pukul | Acara | Penanggung jawab". {bulan} diganti bulan data.
     */
    public const TEMPLAT_AGENDA = <<<'TEKS'
        13.00-13.15 | Pembukaan | Kepala Puskesmas
        13.15-13.45 | Pengenalan program baru |
        13.45-14.30 | Inventarisasi hasil kegiatan bulan {bulan} (termasuk hambatan) dan evaluasi pelayanan | Klaster 1 s/d 5
         | Analisa pemecahan masalah | Klaster 1 s/d 5
        14.30-15.30 | Penyusunan kegiatan bulan berikutnya | Manajemen inti
        15.30-16.00 | Pembagian tugas bulan berikutnya dan penetapan bahan lintas sektor | Manajemen inti
        16.00 | Penutup |
        TEKS;

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    public static function templatAgenda(int $bulanData): string
    {
        return str_replace('{bulan}', Bulan::nama($bulanData), self::TEMPLAT_AGENDA);
    }

    /**
     * Bulan dan tahun rapat: dari tanggal rapat bila sudah diisi, selain
     * itu bulan sesudah bulan data.
     *
     * @return array{0: int, 1: int} [bulan, tahun]
     */
    public function bulanRapat(): array
    {
        if ($this->tanggal_rapat) {
            return [(int) $this->tanggal_rapat->month, (int) $this->tanggal_rapat->year];
        }

        return $this->bulan === 12 ? [1, $this->tahun + 1] : [$this->bulan + 1, $this->tahun];
    }

    /**
     * Agenda sebagai baris tabel. Tiap baris teks "Pukul | Acara | PJ";
     * baris tanpa tanda "|" dianggap acara saja. Nomor di depan dibuang.
     *
     * @return array<int, array{pukul: string, acara: string, pj: string}>
     */
    public function barisAgenda(): array
    {
        $hasil = [];

        foreach (preg_split('/\R/u', (string) $this->agenda) as $baris) {
            if (trim($baris) === '') {
                continue;
            }

            $bagian = array_map('trim', explode('|', $baris));
            if (count($bagian) === 1) {
                $bagian = ['', $bagian[0], ''];
            }

            $acara = preg_replace('/^\d{1,2}\s*[.)]\s+/u', '', $bagian[1] ?? '') ?? '';
            if ($acara === '' && ($bagian[0] ?? '') === '') {
                continue;
            }

            $hasil[] = [
                'pukul' => $bagian[0] ?? '',
                'acara' => $acara,
                'pj' => implode(' | ', array_slice($bagian, 2)),
            ];
        }

        return $hasil;
    }
}
