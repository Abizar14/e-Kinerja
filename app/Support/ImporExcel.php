<?php

namespace App\Support;

/**
 * Mengubah isi file Excel puskesmas (SPM dan REKAP Indikator Mutu) menjadi
 * daftar yang bentuknya sama dengan bagian "spm" dan "mutu" pada
 * data_awal.json, supaya bisa disimpan dengan DataAwalSeeder.
 *
 * Angka di Excel ditulis dengan banyak gaya (0,85 / "86,67 %" / "0%%" /
 * 100 / 52). Semuanya diubah menjadi angka persen 0-100. Angka yang
 * meragukan tetap diambil, tetapi dicatat di $catatan supaya bisa dicek.
 */
class ImporExcel
{
    /** Nama sheet di file mutu => kode kelompok di aplikasi. */
    public const SHEET_MUTU = [
        'KLASTER 1' => 'K1',
        'KLASTER 2' => 'K2',
        'KLASTER 3' => 'K3',
        'KLASTER 4' => 'K4',
        'KLASTER 5' => 'K5',
        'PPI' => 'PPI',
        'KESELAMATAN PASIEN' => 'KP',
        'K3' => 'K3L',
    ];

    /** Kolom bulan sheet mutu: G-L (Jan-Jun), N-S (Jul-Des). */
    private const KOLOM_BULAN_MUTU = [7, 8, 9, 10, 11, 12, 14, 15, 16, 17, 18, 19];

    /** Kolom sheet SPM: E-P bulan, Q sasaran riil, R sasaran DKK. */
    private const KOLOM_BULAN_SPM = [5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16];

    /** @var string[] */
    public array $catatan = [];

    /** Baca semua sheet "SPM <tahun>". */
    public function bacaSpm(string $berkas): array
    {
        $xlsx = new BacaXlsx($berkas);
        $hasil = [];

        foreach ($xlsx->namaSheet() as $nama) {
            if (! preg_match('/(20\d\d)/', $nama, $m)) {
                continue;
            }

            $tahun = (int) $m[1];
            $sudah = [];

            foreach ($xlsx->isiSheet($nama) as $baris) {
                $kode = trim((string) ($baris[3] ?? ''));

                // Tabel ringkas di bawah tabel utama memakai kode yang sama.
                if (! preg_match('/^SPM\s*\d+$/i', $kode) || isset($sudah[$kode])) {
                    continue;
                }
                $sudah[$kode] = true;

                $target = self::angkaBiasa($baris[4] ?? null);
                if ($target !== null && $target > 0 && $target <= 1) {
                    $target *= 100; // Excel menulis 100% sebagai 1
                }

                $hasil[] = [
                    'tahun' => $tahun,
                    'kode_spm' => $kode,
                    'nama' => trim((string) ($baris[2] ?? '')),
                    'target' => $target ?? 100,
                    'sasaran_riil' => self::angkaBiasa($baris[17] ?? null),
                    'sasaran_dkk' => self::angkaBiasa($baris[18] ?? null),
                    'bulanan' => array_map(fn ($k) => self::angkaBiasa($baris[$k] ?? null), self::KOLOM_BULAN_SPM),
                ];
            }
        }

        return $hasil;
    }

    /** Baca semua sheet kelompok pada file REKAP Indikator Mutu. */
    public function bacaMutu(string $berkas, int $tahun): array
    {
        $xlsx = new BacaXlsx($berkas);
        $hasil = [];

        foreach ($xlsx->namaSheet() as $namaSheet) {
            $kelompok = self::SHEET_MUTU[strtoupper(trim($namaSheet))] ?? null;

            if ($kelompok === null) {
                $this->catatan[] = "Sheet '{$namaSheet}' dilewati karena tidak dikenal.";

                continue;
            }

            $nomor = 0;
            $jenisTerakhir = null;

            foreach ($xlsx->isiSheet($namaSheet) as $r => $baris) {
                if ($r < 7) {
                    continue; // judul dan kepala tabel
                }

                $nama = trim((string) ($baris[3] ?? ''));
                $jenis = trim((string) ($baris[2] ?? ''));

                if (strcasecmp($nama, 'mengetahui') === 0 || strcasecmp($jenis, 'mengetahui') === 0) {
                    break; // blok tanda tangan: tabel indikator sudah selesai
                }

                if ($jenis !== '') {
                    $jenisTerakhir = $jenis;
                }

                if ($nama === '') {
                    continue;
                }

                $nomor++;
                $kode = sprintf('MUT-%s-%02d', $kelompok, $nomor);
                $tempat = "{$namaSheet} baris {$r} ({$kode})";

                $targetMentah = $baris[6] ?? null;
                $operator = '>=';
                if (is_string($targetMentah) && str_starts_with(trim($targetMentah), '<')) {
                    $operator = '<=';
                    $targetMentah = ltrim(trim($targetMentah), '<');
                }

                $bulanan = [];
                foreach (self::KOLOM_BULAN_MUTU as $i => $kolom) {
                    $bulanan[] = $this->persen($baris[$kolom] ?? null, $tempat.' bulan '.($i + 1));
                }

                $pjTeks = preg_replace('/\s*\n\s*/', ' / ', trim((string) ($baris[4] ?? '')));

                $hasil[] = [
                    'tahun' => $tahun,
                    'kode' => $kode,
                    'kelompok' => $kelompok,
                    'jenis_pelayanan' => $jenisTerakhir,
                    'nama' => $nama,
                    'pj_teks' => $pjTeks,
                    'profil' => ($baris[5] ?? null) === true,
                    'target' => $this->persen($targetMentah, $tempat.' target'),
                    'operator' => $operator,
                    'bulanan' => $bulanan,
                    'analisa' => trim((string) ($baris[21] ?? '')) ?: null,
                    'rtl' => trim((string) ($baris[22] ?? '')) ?: null,
                ];
            }
        }

        return $hasil;
    }

    /** Tahun pada judul sheet mutu ("TAHUN 2026"), bila ada. */
    public static function tahunMutu(string $berkas): ?int
    {
        $xlsx = new BacaXlsx($berkas);

        foreach ($xlsx->namaSheet() as $nama) {
            foreach (array_slice($xlsx->isiSheet($nama), 0, 5, true) as $baris) {
                foreach ($baris as $nilai) {
                    if (is_string($nilai) && preg_match('/TAHUN\s+(20\d\d)/i', $nilai, $m)) {
                        return (int) $m[1];
                    }
                }
            }
        }

        return null;
    }

    /** Angka mentah (jumlah orang, sasaran). Teks kosong atau spasi menjadi null. */
    public static function angkaBiasa(mixed $nilai): ?float
    {
        if ($nilai === null || is_bool($nilai)) {
            return null;
        }

        if (is_float($nilai) || is_int($nilai)) {
            return (float) $nilai;
        }

        $teks = str_replace(['.', ','], ['', '.'], trim((string) $nilai));

        return is_numeric($teks) ? (float) $teks : null;
    }

    /**
     * Ubah isi sel menjadi angka persen 0-100.
     *
     * - Teks bertanda % ("86,67 %", "0%%", "78.57%") dibaca apa adanya.
     * - Angka <= 2 dianggap pecahan (format persen Excel): 0,85 -> 85.
     * - Angka > 2 dianggap sudah persen: 52 -> 52.
     */
    public function persen(mixed $nilai, string $tempat): ?float
    {
        if ($nilai === null || is_bool($nilai)) {
            return null;
        }

        if (is_float($nilai) || is_int($nilai)) {
            $hasil = abs($nilai) <= 2 ? $nilai * 100 : (float) $nilai;
        } else {
            $teks = trim((string) $nilai);

            if ($teks === '') {
                return null;
            }

            $bersih = str_replace(['%', ' ', ','], ['', '', '.'], $teks);

            if (! is_numeric($bersih)) {
                $this->catatan[] = "{$tempat}: '{$teks}' bukan angka, dianggap kosong.";

                return null;
            }

            $angka = (float) $bersih;
            $hasil = (str_contains($teks, '%') || abs($angka) > 2) ? $angka : $angka * 100;
        }

        $hasil = round($hasil, 2);

        if ($hasil < 0 || $hasil > 100) {
            $this->catatan[] = "{$tempat}: tertulis ".var_export($nilai, true).", terbaca {$hasil}% (di luar 0-100).";
        }

        return $hasil;
    }
}
