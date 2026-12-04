<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use Illuminate\Support\Collection;

/**
 * Rekap Penilaian Kinerja Puskesmas (PKP) Klaster 2-5 dan UKM Pengembangan.
 *
 * Rumus mengikuti Excel PKP:
 * - Target sasaran (T) = sasaran x target %, atau angka T yang ditulis
 *   langsung di Excel.
 * - Capaian setahun (H) = jumlah bulan (SUM), jumlah bulan / 12, atau angka
 *   bulan terakhir, sesuai rumus kolom "Abs" di Excel.
 * - Cakupan subvariabel = H / T x 100. Untuk indikator persen:
 *   persen rata-rata / target x 100.
 * - Nilai variabel dan klaster = rata-rata cakupan di bawahnya. Cakupan di
 *   atas 100% dihitung 100 supaya satu indikator tidak menutupi yang lain.
 * - Indikator yang belum punya sasaran atau target tidak ikut dirata-rata
 *   (di Excel muncul sebagai #DIV/0!).
 */
class RekapPkp
{
    /** Kode kelompok yang punya lembar PKP, sesuai urutan Excel. */
    public const KLASTER = ['K2', 'K3', 'K4', 'K5', 'UKMP'];

    /** Kategori kinerja dari kaki lembar Excel PKP. */
    public static function kategori(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $batas = (array) config('ekinerja.pkp.kategori');

        if ($nilai > (float) ($batas['baik'] ?? 91)) {
            return 'baik';
        }

        return $nilai >= (float) ($batas['cukup'] ?? 81) ? 'cukup' : 'kurang';
    }

    public static function namaKategori(?string $kategori): string
    {
        return match ($kategori) {
            'baik' => 'Baik',
            'cukup' => 'Cukup',
            'kurang' => 'Kurang',
            default => 'Belum dinilai',
        };
    }

    /**
     * Susun rekap satu tahun, memakai angka Januari sampai $sampaiBulan.
     *
     * @return array{klaster: array, nilai: ?float, kategori: ?string, jumlah: int, dinilai: int}
     */
    public static function susun(int $tahun, int $sampaiBulan = 12): array
    {
        $daftar = Indikator::query()
            ->with('kelompok')
            ->tahun($tahun)
            ->label('PKP')
            ->where('aktif', true)
            // Skor manajemen Klaster 1 dihitung terpisah (skala 0-10), lihat manajemen().
            ->where('tipe_input', '!=', 'skor')
            ->get()
            ->sortBy(fn (Indikator $i) => [$i->pkp_urutan ?? PHP_INT_MAX, $i->urutan, $i->kode])
            ->values();

        $capaian = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', '<=', $sampaiBulan)
            ->get()
            ->groupBy('indikator_id');

        $kelompok = Kelompok::query()->get()->keyBy('kode');

        // Pohon: klaster -> judul kelompok bertingkat -> indikator.
        $pohon = [];
        foreach ($daftar as $indikator) {
            $baris = self::indikator($indikator, $capaian->get($indikator->id) ?? collect());
            $jalur = $indikator->pkp_jalur;

            if (! is_array($jalur) || $jalur === []) {
                $jalur = [$indikator->kelompok->kode ?? 'LAIN', 'Indikator lain berlabel PKP'];
            }

            $kode = (string) array_shift($jalur);
            $pohon[$kode] ??= ['judul' => $kode, 'anak' => [], 'indikator' => []];

            $simpul = &$pohon[$kode];
            foreach ($jalur as $judul) {
                $simpul['anak'][$judul] ??= ['judul' => $judul, 'anak' => [], 'indikator' => []];
                $simpul = &$simpul['anak'][$judul];
            }
            $simpul['indikator'][] = $baris;
            unset($simpul);
        }

        // Urutkan klaster seperti Excel; kelompok lain di belakang.
        uksort($pohon, function ($a, $b) {
            $ia = array_search($a, self::KLASTER, true);
            $ib = array_search($b, self::KLASTER, true);

            return [$ia === false ? 99 : $ia, $a] <=> [$ib === false ? 99 : $ib, $b];
        });

        $klaster = [];
        foreach ($pohon as $kode => $simpul) {
            $simpul = self::hitungSimpul($simpul);
            $simpul['kode'] = $kode;
            $simpul['judul'] = $kelompok->get($kode)->nama ?? $kode;
            $simpul['kategori'] = self::kategori($simpul['nilai']);
            $klaster[] = $simpul;
        }

        $nilaiKlaster = array_values(array_filter(array_column($klaster, 'nilai'), fn ($n) => $n !== null));
        $nilai = $nilaiKlaster === [] ? null : round(array_sum($nilaiKlaster) / count($nilaiKlaster), 2);

        return [
            'klaster' => $klaster,
            'nilai' => $nilai,
            'kategori' => self::kategori($nilai),
            'jumlah' => array_sum(array_column($klaster, 'jumlah')),
            'dinilai' => array_sum(array_column($klaster, 'dinilai')),
        ];
    }

    /** Kategori kinerja manajemen (skala 0-10) dari kaki lembar Klaster 1. */
    public static function kategoriManajemen(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $batas = (array) config('ekinerja.pkp.manajemen');

        if ($nilai > (float) ($batas['baik'] ?? 8.5)) {
            return 'baik';
        }

        return $nilai >= (float) ($batas['cukup'] ?? 5.5) ? 'cukup' : 'kurang';
    }

    /**
     * Rekap Klaster 1 (manajemen), memakai skor Januari sampai $sampaiBulan.
     *
     * Rumus mengikuti lembar Klaster 1:
     * - Skor variabel = skor bulan terakhir yang terisi (kondisi terkini).
     * - Nilai kelompok variabel = rata-rata skor variabelnya.
     * - Nilai Klaster 1 = rata-rata nilai kelompok, skala 0-10.
     * - Variabel yang belum pernah diberi skor tidak ikut dirata-rata
     *   (di Excel dihitung 0), dan ditampilkan sebagai "belum dinilai".
     *
     * @return array{kelompok: array, nilai: ?float, kategori: ?string, jumlah: int, dinilai: int}
     */
    public static function manajemen(int $tahun, int $sampaiBulan = 12): array
    {
        $daftar = Indikator::query()
            ->with('pj')
            ->tahun($tahun)
            ->label('PKP')
            ->where('aktif', true)
            ->where('tipe_input', 'skor')
            ->get()
            ->sortBy(fn (Indikator $i) => [$i->pkp_urutan ?? PHP_INT_MAX, $i->urutan, $i->kode])
            ->values();

        $capaian = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', '<=', $sampaiBulan)
            ->get()
            ->groupBy('indikator_id');

        $kelompok = [];
        foreach ($daftar as $indikator) {
            $jalur = is_array($indikator->pkp_jalur) ? $indikator->pkp_jalur : [];
            $judul = $jalur[1] ?? ($indikator->jenis_pelayanan ?: 'Manajemen');

            $bulanan = array_fill(1, 12, null);
            $analisa = null;
            foreach ($capaian->get($indikator->id) ?? [] as $c) {
                if ($c->nilai !== null) {
                    $bulanan[(int) $c->bulan] = (float) $c->nilai;
                }
            }
            $skor = null;
            $bulanSkor = null;
            foreach ($bulanan as $bulan => $nilai) {
                if ($nilai !== null) {
                    $skor = $nilai;
                    $bulanSkor = $bulan;
                }
            }
            $terakhir = ($capaian->get($indikator->id) ?? collect())
                ->filter(fn (Capaian $c) => filled($c->analisa) || filled($c->rtl))
                ->sortBy('bulan')
                ->last();

            $kelompok[$judul] ??= ['judul' => $judul, 'indikator' => []];
            $kelompok[$judul]['indikator'][] = [
                'indikator' => $indikator,
                'sub' => $jalur[2] ?? null,
                'bulanan' => $bulanan,
                'skor' => $skor,
                'bulan_skor' => $bulanSkor,
                'analisa' => $terakhir?->analisa,
                'rtl' => $terakhir?->rtl,
            ];
        }

        foreach ($kelompok as &$satu) {
            $skor = array_values(array_filter(array_column($satu['indikator'], 'skor'), fn ($n) => $n !== null));
            $satu['jumlah'] = count($satu['indikator']);
            $satu['dinilai'] = count($skor);
            $satu['nilai'] = $skor === [] ? null : round(array_sum($skor) / count($skor), 2);
            $satu['kategori'] = self::kategoriManajemen($satu['nilai']);
        }
        unset($satu);

        $kelompok = array_values($kelompok);
        $nilaiKelompok = array_values(array_filter(array_column($kelompok, 'nilai'), fn ($n) => $n !== null));
        $nilai = $nilaiKelompok === [] ? null : round(array_sum($nilaiKelompok) / count($nilaiKelompok), 2);

        return [
            'kelompok' => $kelompok,
            'nilai' => $nilai,
            'kategori' => self::kategoriManajemen($nilai),
            'jumlah' => array_sum(array_column($kelompok, 'jumlah')),
            'dinilai' => array_sum(array_column($kelompok, 'dinilai')),
        ];
    }

    /** Nilai satu simpul = rata-rata nilai anak dan indikator langsungnya. */
    private static function hitungSimpul(array $simpul): array
    {
        $nilai = [];
        $jumlah = 0;
        $dinilai = 0;

        $anak = [];
        foreach ($simpul['anak'] as $satu) {
            $satu = self::hitungSimpul($satu);
            $anak[] = $satu;
            $jumlah += $satu['jumlah'];
            $dinilai += $satu['dinilai'];
            if ($satu['nilai'] !== null) {
                $nilai[] = $satu['nilai'];
            }
        }

        foreach ($simpul['indikator'] as $baris) {
            $jumlah++;
            if ($baris['nilai'] !== null) {
                $dinilai++;
                $nilai[] = $baris['nilai'];
            }
        }

        $simpul['anak'] = $anak;
        $simpul['jumlah'] = $jumlah;
        $simpul['dinilai'] = $dinilai;
        $simpul['nilai'] = $nilai === [] ? null : round(array_sum($nilai) / count($nilai), 2);
        $simpul['kategori'] = self::kategori($simpul['nilai']);

        return $simpul;
    }

    /** Hitung cakupan satu indikator. */
    public static function indikator(Indikator $indikator, ?Collection $capaian = null): array
    {
        $rekap = Rekap::indikator($indikator, $capaian);
        $persen = $indikator->tipe_input === 'rasio_bulanan';
        $hitung = $indikator->pkp_hitung ?? ($persen ? 'persen' : 'jumlah');
        $target = $indikator->pkp_target ?? $indikator->target;
        // Sasaran riil SPM sering kosong; Excel SPM memakai sasaran DKK.
        $sasaran = $persen ? null : ($indikator->pkp_sasaran ?? $indikator->sasaran_riil ?? $indikator->sasaran_dkk);
        $targetAbs = null;
        $hasil = null;
        $cakupan = null;
        $alasan = null;

        if ($indikator->tipe_input === 'skor') {
            $alasan = 'Indikator skor belum dinilai di rekap PKP.';
        } elseif ($persen) {
            $hasil = $rekap['total'];

            if ($target === null) {
                $alasan = 'Target belum diisi.';
            } elseif ($hasil === null) {
                $alasan = 'Belum ada angka bulanan.';
            } elseif ($indikator->operator === '<=') {
                $cakupan = $hasil <= $target ? 100.0 : ($hasil > 0 ? $target / $hasil * 100 : null);
            } else {
                $cakupan = $target > 0 ? $hasil / $target * 100 : null;
            }
        } else {
            $jumlah = (float) $rekap['jumlah_pembilang'];
            $hasil = match ($hitung) {
                'rata12' => $jumlah / 12,
                'terakhir' => self::angkaTerakhir($rekap['bulanan']),
                default => $jumlah,
            };

            $targetAbs = $indikator->pkp_target_abs
                ?? ($sasaran !== null ? $sasaran * ($target ?? 100) / 100 : null);

            if ($targetAbs === null || $targetAbs <= 0) {
                $targetAbs = null;
                $alasan = 'Sasaran belum diisi.';
            } else {
                $cakupan = $hasil / $targetAbs * 100;
            }
        }

        $cakupan = $cakupan === null ? null : round($cakupan, 2);

        return [
            'indikator' => $indikator,
            'persen' => $persen,
            'hitung' => $hitung,
            'sasaran' => $sasaran,
            'target' => $target,
            'target_abs' => $targetAbs === null ? null : round($targetAbs, 2),
            'hasil' => $hasil === null ? null : round((float) $hasil, 2),
            'cakupan' => $cakupan,
            // Nilai yang ikut dirata-rata, paling tinggi 100.
            'nilai' => $cakupan === null ? null : min(100.0, $cakupan),
            'kategori' => self::kategori($cakupan === null ? null : min(100.0, $cakupan)),
            'bulan_terisi' => $rekap['bulan_terisi'],
            'bulanan' => $rekap['bulanan'],
            'analisa_terakhir' => $rekap['analisa_terakhir'],
            'alasan' => $alasan,
            'spm' => $indikator->kode !== null && str_starts_with($indikator->kode, 'SPM-'),
        ];
    }

    private static function angkaTerakhir(array $bulanan): float
    {
        $akhir = 0.0;
        foreach ($bulanan as $isi) {
            if ($isi['ada'] && $isi['pembilang'] !== null) {
                $akhir = (float) $isi['pembilang'];
            }
        }

        return $akhir;
    }

    /** Keterangan singkat rumus capaian setahun. */
    public static function namaHitung(string $hitung): string
    {
        return match ($hitung) {
            'rata12' => 'jumlah bulan ÷ 12',
            'terakhir' => 'angka bulan terakhir',
            'persen' => 'rata-rata persen',
            default => 'jumlah bulan',
        };
    }
}
