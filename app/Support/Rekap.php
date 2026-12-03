<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;
use Illuminate\Support\Collection;

/**
 * Menyusun angka rekap tahunan dari data capaian bulanan.
 *
 * Semua perhitungan dikumpulkan di sini supaya rumusnya hanya ada di satu
 * tempat dan mudah diperiksa.
 *
 * Aturan persen untuk indikator rasio (PRD R1, R2):
 * - sifat "bulanan"  : Σ pembilang ÷ Σ penyebut seluruh bulan dalam periode.
 * - sifat "kumulatif": nilai bulan terakhir yang terisi dalam periode
 *                      (contoh: cakupan imunisasi yang terus bertambah).
 * - data impor Excel : bulan yang hanya berisi persen (tanpa pembilang dan
 *                      penyebut) tidak bisa dijumlahkan, jadi periode yang
 *                      memuatnya dihitung rata-rata persen seperti AVERAGE()
 *                      di Excel, dan ditandai di rekap.
 */
class Rekap
{
    /** Batas "mendekati": capaian minimal 80% dari target (PRD R4). */
    public const BATAS_MENDEKATI = 0.8;

    /**
     * Rekap satu indikator sepanjang satu tahun.
     *
     * Kembaliannya berisi: angka tiap bulan, jumlah per triwulan dan
     * semester, total setahun, dan persentase terhadap sasaran.
     */
    public static function indikator(Indikator $indikator, ?Collection $capaian = null): array
    {
        $capaian ??= Capaian::query()->where('indikator_id', $indikator->id)->get();
        $perBulan = $capaian->keyBy('bulan');

        $bulanan = [];
        foreach (range(1, 12) as $bulan) {
            $baris = $perBulan->get($bulan);

            $bulanan[$bulan] = [
                'ada' => $baris !== null && $baris->terisi(),
                'pembilang' => $baris?->pembilang,
                'penyebut' => $baris?->penyebut,
                'nilai' => $baris?->nilai,
                'analisa' => $baris?->analisa,
                'rtl' => $baris?->rtl,
                'status' => $baris?->status ?? 'kosong',
                'id' => $baris?->id,
                // Diisi lewat aplikasi tetapi belum diverifikasi Tim Mutu.
                // Angka impor Excel (tanpa pengisi) tidak ditandai.
                'belum_verifikasi' => $baris !== null && $baris->diisi_oleh !== null
                    && $baris->status !== 'terverifikasi',
            ];
        }

        $jumlahPembilang = (float) $capaian->sum(fn (Capaian $c) => (float) $c->pembilang);
        $jumlahPenyebut = (float) $capaian->sum(fn (Capaian $c) => (float) $c->penyebut);

        $triwulan = [];
        foreach (Bulan::TRIWULAN as $tw => $bulanTw) {
            $triwulan[$tw] = self::periode($indikator, $bulanan, $bulanTw);
        }

        $semester = [
            1 => self::periode($indikator, $bulanan, range(1, 6)),
            2 => self::periode($indikator, $bulanan, range(7, 12)),
        ];

        $setahun = self::periode($indikator, $bulanan, range(1, 12));

        // Angka kumulatif berjalan, dipakai untuk grafik.
        $kumulatif = [];
        $berjalan = 0.0;
        foreach (range(1, 12) as $bulan) {
            if ($bulanan[$bulan]['ada']) {
                $berjalan += (float) $bulanan[$bulan]['nilai'];
            }
            $kumulatif[$bulan] = $bulanan[$bulan]['ada'] ? round($berjalan, 2) : null;
        }

        return [
            'indikator' => $indikator,
            'bulanan' => $bulanan,
            'triwulan' => $triwulan,
            'semester' => $semester,
            'kumulatif' => $kumulatif,
            'jumlah_pembilang' => $jumlahPembilang,
            'jumlah_penyebut' => $jumlahPenyebut,
            'total' => self::isRasio($indikator)
                ? $setahun['persen']
                : ($jumlahPembilang > 0 ? round($jumlahPembilang, 2) : null),
            // Ada bulan hasil impor Excel yang dihitung rata-rata persen.
            'rata_rata_persen' => $setahun['rata_rata'],
            'persen_riil' => self::persenSasaran($indikator->sasaran_riil, $jumlahPembilang),
            'persen_dkk' => self::persenSasaran($indikator->sasaran_dkk, $jumlahPembilang),
            'bulan_terisi' => collect($bulanan)->where('ada', true)->count(),
            'analisa_terakhir' => self::analisaTerakhir($bulanan),
        ];
    }

    /**
     * Angka satu periode (triwulan, semester, atau setahun).
     *
     * @param  int[]  $daftarBulan
     */
    private static function periode(Indikator $indikator, array $bulanan, array $daftarBulan): array
    {
        $terisi = [];
        foreach ($daftarBulan as $bulan) {
            if ($bulanan[$bulan]['ada']) {
                $terisi[$bulan] = $bulanan[$bulan];
            }
        }

        $pembilang = array_sum(array_map(fn ($b) => (float) $b['pembilang'], $terisi));
        $penyebut = array_sum(array_map(fn ($b) => (float) $b['penyebut'], $terisi));
        $jumlah = array_sum(array_map(fn ($b) => (float) $b['nilai'], $terisi));

        $persen = null;
        $rataRata = false;

        if (self::isRasio($indikator) && $terisi !== []) {
            $tanpaPenyebut = array_filter($terisi, fn ($b) => (float) $b['penyebut'] <= 0);

            if ($indikator->sifat === 'kumulatif') {
                $terakhir = end($terisi);
                $persen = $terakhir['nilai'] === null ? null : round((float) $terakhir['nilai'], 2);
            } elseif ($tanpaPenyebut === []) {
                $persen = $penyebut > 0 ? round($pembilang / $penyebut * 100, 2) : null;
            } else {
                $nilai = array_filter(array_map(fn ($b) => $b['nilai'], $terisi), fn ($n) => $n !== null);
                $persen = $nilai === [] ? null : round(array_sum(array_map('floatval', $nilai)) / count($nilai), 2);
                $rataRata = true;
            }
        }

        return [
            'ada' => $terisi !== [],
            'pembilang' => $pembilang,
            'penyebut' => $penyebut,
            'jumlah' => round($jumlah, 2),
            'bulan_isi' => count($terisi),
            'persen' => $persen,
            'rata_rata' => $rataRata,
        ];
    }

    private static function isRasio(Indikator $indikator): bool
    {
        return $indikator->tipe_input === 'rasio_bulanan';
    }

    private static function persenSasaran(mixed $sasaran, float $capaian): ?float
    {
        $sasaran = (float) $sasaran;

        return $sasaran > 0 ? round($capaian / $sasaran * 100, 2) : null;
    }

    /** Apakah angka sudah memenuhi target, mengikuti operator indikatornya. */
    public static function tercapai(Indikator $indikator, ?float $angka): ?bool
    {
        $status = self::status($indikator, $angka);

        return $status === null ? null : $status === 'tercapai';
    }

    /**
     * Status warna (PRD R4): "tercapai" (hijau) bila memenuhi target,
     * "mendekati" (kuning) bila minimal 80% dari target, selain itu "kurang"
     * (merah). Untuk indikator "semakin kecil semakin baik" dibalik: kuning
     * bila tidak lebih dari target ÷ 0,8.
     */
    public static function status(Indikator $indikator, ?float $angka): ?string
    {
        if ($angka === null || $indikator->target === null) {
            return null;
        }

        $target = (float) $indikator->target;

        if ($indikator->operator === '<=') {
            if ($angka <= $target) {
                return 'tercapai';
            }

            return ($target > 0 && $angka <= $target / self::BATAS_MENDEKATI) ? 'mendekati' : 'kurang';
        }

        if ($angka >= $target) {
            return 'tercapai';
        }

        return $angka >= $target * self::BATAS_MENDEKATI ? 'mendekati' : 'kurang';
    }

    /** Analisa dari bulan terisi yang paling akhir, untuk ditampilkan di rekap. */
    private static function analisaTerakhir(array $bulanan): ?array
    {
        foreach (array_reverse($bulanan, true) as $bulan => $isi) {
            if ($isi['ada'] && $isi['analisa']) {
                return [
                    'bulan' => $bulan,
                    'analisa' => $isi['analisa'],
                    'rtl' => $isi['rtl'],
                ];
            }
        }

        return null;
    }
}
