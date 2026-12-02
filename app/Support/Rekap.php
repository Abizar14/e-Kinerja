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
 */
class Rekap
{
    /**
     * Rekap satu indikator sepanjang satu tahun.
     *
     * Kembaliannya berisi: angka tiap bulan, jumlah per triwulan, total
     * setahun, dan persentase terhadap sasaran.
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
            ];
        }

        $jumlahPembilang = (float) $capaian->sum(fn (Capaian $c) => (float) $c->pembilang);
        $jumlahPenyebut = (float) $capaian->sum(fn (Capaian $c) => (float) $c->penyebut);

        // Triwulan: untuk indikator rasio dijumlahkan dulu pembilang dan
        // penyebutnya, baru dibagi. Menjumlahkan persen antar bulan salah.
        $triwulan = [];
        foreach (Bulan::TRIWULAN as $tw => $bulanTw) {
            $pb = 0.0;
            $py = 0.0;
            $jml = 0.0;
            $adaIsi = false;

            foreach ($bulanTw as $bulan) {
                if (! $bulanan[$bulan]['ada']) {
                    continue;
                }
                $adaIsi = true;
                $pb += (float) $bulanan[$bulan]['pembilang'];
                $py += (float) $bulanan[$bulan]['penyebut'];
                $jml += (float) $bulanan[$bulan]['nilai'];
            }

            $triwulan[$tw] = [
                'ada' => $adaIsi,
                'pembilang' => $pb,
                'penyebut' => $py,
                'jumlah' => $jml,
                'persen' => $indikator->tipe_input === 'rasio_bulanan'
                    ? ($py > 0 ? round($pb / $py * 100, 2) : null)
                    : null,
            ];
        }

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
            'kumulatif' => $kumulatif,
            'jumlah_pembilang' => $jumlahPembilang,
            'jumlah_penyebut' => $jumlahPenyebut,
            'total' => self::total($indikator, $jumlahPembilang, $jumlahPenyebut),
            'persen_riil' => self::persenSasaran($indikator->sasaran_riil, $jumlahPembilang),
            'persen_dkk' => self::persenSasaran($indikator->sasaran_dkk, $jumlahPembilang),
            'bulan_terisi' => collect($bulanan)->where('ada', true)->count(),
            'semester' => self::semester($indikator, $triwulan),
            'analisa_terakhir' => self::analisaTerakhir($bulanan),
        ];
    }

    /**
     * Total setahun.
     *
     * Indikator rasio: jumlah pembilang dibagi jumlah penyebut (bukan
     * rata-rata persen bulanan). Indikator kumulatif: jumlah layanan.
     */
    private static function total(Indikator $indikator, float $pembilang, float $penyebut): ?float
    {
        if ($indikator->tipe_input === 'rasio_bulanan') {
            return $penyebut > 0 ? round($pembilang / $penyebut * 100, 2) : null;
        }

        return $pembilang > 0 ? round($pembilang, 2) : null;
    }

    private static function persenSasaran(mixed $sasaran, float $capaian): ?float
    {
        $sasaran = (float) $sasaran;

        return $sasaran > 0 ? round($capaian / $sasaran * 100, 2) : null;
    }

    /** Apakah angka sudah memenuhi target, mengikuti operator indikatornya. */
    public static function tercapai(Indikator $indikator, ?float $angka): ?bool
    {
        if ($angka === null || $indikator->target === null) {
            return null;
        }

        $target = (float) $indikator->target;

        return match ($indikator->operator) {
            '<=' => $angka <= $target,
            '<' => $angka < $target,
            '>' => $angka > $target,
            '=' => abs($angka - $target) < 0.005,
            default => $angka >= $target,
        };
    }

    /**
     * Total per semester: semester 1 dari triwulan 1-2, semester 2 dari 3-4.
     * Pembilang dan penyebut dijumlahkan dulu, baru dibagi.
     */
    private static function semester(Indikator $indikator, array $triwulan): array
    {
        $hasil = [];

        foreach ([1 => [1, 2], 2 => [3, 4]] as $nomor => $isiSemester) {
            $pembilang = 0.0;
            $penyebut = 0.0;
            $ada = false;

            foreach ($isiSemester as $tw) {
                if (! $triwulan[$tw]['ada']) {
                    continue;
                }
                $ada = true;
                $pembilang += $triwulan[$tw]['pembilang'];
                $penyebut += $triwulan[$tw]['penyebut'];
            }

            $hasil[$nomor] = [
                'ada' => $ada,
                'jumlah' => round($pembilang, 2),
                'persen' => ($indikator->tipe_input === 'rasio_bulanan' && $penyebut > 0)
                    ? round($pembilang / $penyebut * 100, 2)
                    : null,
            ];
        }

        return $hasil;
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
