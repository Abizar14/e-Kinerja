<?php

namespace App\Support;

use App\Models\Indikator;

/**
 * Baca lembar "Klaster 1" (penilaian manajemen) dari Excel PKP.
 *
 * Bentuk lembar:
 * - Baris judul: "Jenis Variabel", "Definisi Operasional", "Nilai 0",
 *   "Nilai 4", "Nilai 7", "Nilai 10", lalu Jan-Des.
 * - Baris kelompok: judul di kolom A, kolom variabel kosong
 *   (mis. "1.Manajemen Inti").
 * - Baris subjudul: hanya kolom variabel berisi teks (mis. "1.1. Tatanan Sehat").
 * - Baris variabel: nama variabel, definisi, keterangan tiap skor, dan skor
 *   per bulan.
 * - Berhenti di baris "Total Nilai Kinerja ...".
 */
class BacaManajemen
{
    private const BULAN = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6,
        'jul' => 7, 'agu' => 8, 'agt' => 8, 'ags' => 8, 'sep' => 9, 'okt' => 10, 'nov' => 11, 'des' => 12,
    ];

    public function __construct(private BacaXlsx $xlsx) {}

    /** Nama lembar Klaster 1 di berkas, atau null bila tidak ada. */
    public function lembar(): ?string
    {
        foreach ($this->xlsx->namaSheet() as $nama) {
            if (preg_match('/^klaster\s*1$/i', trim($nama))) {
                return $nama;
            }
        }

        return null;
    }

    /**
     * @return array{variabel: array<int, array>, dilewati: string[]}|null
     */
    public function baca(): ?array
    {
        $lembar = $this->lembar();
        if ($lembar === null) {
            return null;
        }

        $isi = $this->xlsx->isiSheet($lembar);
        $kolom = $this->cariKolom($isi);
        if ($kolom === null) {
            return ['variabel' => [], 'dilewati' => ["Lembar {$lembar}: baris judul \"Nilai 0 / Nilai 4 / Nilai 7 / Nilai 10\" tidak ditemukan."]];
        }

        $variabel = [];
        $dilewati = [];
        $kelompok = null;
        $nomorKelompok = 0;
        $sub = null;
        $terakhir = max(array_keys($isi));

        for ($r = $kolom['mulai']; $r <= $terakhir; $r++) {
            $sel = $isi[$r] ?? [];
            $nama = $this->teks($sel[$kolom['variabel']] ?? null);
            $judulA = $this->teks($sel[$kolom['no']] ?? null);

            if ($nama !== null && preg_match('/total\s+nilai|rata-?rata\s+kinerja/i', $nama)) {
                break;
            }

            $skala = [];
            foreach ($kolom['skala'] as $skor => $k) {
                $teks = $this->teks($sel[$k] ?? null);
                if ($teks !== null) {
                    $skala[$skor] = $teks;
                }
            }
            $definisi = $this->teks($sel[$kolom['definisi']] ?? null);
            $adaBulan = false;
            foreach ($kolom['bulan'] as $k) {
                if (isset($sel[$k]) && $this->teks($sel[$k]) !== null) {
                    $adaBulan = true;
                }
            }

            // Baris kelompok: kolom variabel kosong. Judul di kolom A, atau
            // kosong tetapi ada nilai akhir (judul lupa ditulis di Excel).
            if ($nama === null && $skala === [] && $definisi === null) {
                $adaNilaiAkhir = $kolom['akhir'] !== null && isset($sel[$kolom['akhir']]);
                if (($judulA !== null && ! preg_match('/^\(\d+\)$/', $judulA)) || $adaNilaiAkhir) {
                    if ($judulA !== null && preg_match('/^klaster\s*\d/i', $judulA)) {
                        continue;
                    }
                    $nomorKelompok++;
                    $sub = null;
                    if ($judulA === null) {
                        $kelompok = 'Kelompok '.$nomorKelompok.' (judul kosong di Excel)';
                        $dilewati[] = "Baris {$r}: judul kelompok variabel kosong di Excel, sementara dinamai \"{$kelompok}\". Lengkapi di Excel lalu impor ulang.";
                    } else {
                        $kelompok = $this->buangNomor($judulA);
                        if (preg_match('/^\s*(\d+)/', $judulA, $m)) {
                            $nomorKelompok = (int) $m[1];
                        }
                    }
                }

                continue;
            }

            // Baris kosong atau baris nomor kolom "(1) (2) (3)".
            if ($nama === null || preg_match('/^\(\d+\)$/', $nama)) {
                continue;
            }

            // Subjudul: hanya teks di kolom variabel.
            if ($skala === [] && $definisi === null && ! $adaBulan) {
                $sub = $this->buangNomor($nama);

                continue;
            }

            $catatan = [];
            $bulanan = [];
            foreach ($kolom['bulan'] as $bulan => $k) {
                $mentah = $sel[$k] ?? null;
                if ($mentah === null || $this->teks($mentah) === null) {
                    $bulanan[$bulan] = null;

                    continue;
                }

                $angka = is_numeric($mentah) ? (float) $mentah : null;
                if ($angka !== null && in_array((int) $angka, Indikator::SKOR, true) && (float) (int) $angka === $angka) {
                    $bulanan[$bulan] = (int) $angka;
                } else {
                    $bulanan[$bulan] = null;
                    $catatan[] = Bulan::nama($bulan).' berisi "'.mb_substr((string) $mentah, 0, 12).'", bukan skor 0/4/7/10 (dilewati)';
                }
            }

            if ($kelompok === null) {
                $kelompok = 'Manajemen';
            }

            $variabel[] = [
                'baris' => $r,
                'nama' => $this->buangNomor($nama),
                'definisi' => $definisi,
                'kelompok' => $kelompok,
                'sub' => $sub,
                'skala' => $skala,
                'bulanan' => $bulanan,
                'catatan' => $catatan,
            ];
        }

        return ['variabel' => $variabel, 'dilewati' => $dilewati];
    }

    /** Cari kolom dari baris judul "Nilai 0 ... Nilai 10" dan nama bulan. */
    private function cariKolom(array $isi): ?array
    {
        foreach ($isi as $r => $sel) {
            if ($r > 30) {
                break;
            }

            $skala = [];
            $bulan = [];
            foreach ($sel as $k => $v) {
                $t = mb_strtolower(trim((string) $v));
                if (preg_match('/^nilai\s*(0|4|7|10)$/', $t, $m)) {
                    $skala[(int) $m[1]] = $k;
                } elseif (($b = self::BULAN[mb_substr($t, 0, 3)] ?? null) !== null && mb_strlen($t) <= 9) {
                    $bulan[$b] ??= $k;
                }
            }

            if (count($skala) < 2) {
                continue;
            }

            // Kolom variabel, definisi, nomor, dan nilai akhir ada di baris
            // judul ini atau baris di atasnya.
            $variabel = $definisi = $no = $akhir = null;
            foreach ([$r - 1, $r] as $rr) {
                foreach ($isi[$rr] ?? [] as $k => $v) {
                    $t = mb_strtolower(trim((string) $v));
                    if (str_contains($t, 'variabel')) {
                        $variabel = $k;
                    } elseif (str_contains($t, 'definisi')) {
                        $definisi = $k;
                    } elseif ($t === 'no') {
                        $no = $k;
                    } elseif (str_contains($t, 'nilai akhir')) {
                        $akhir = $k;
                    }
                }
            }

            ksort($skala);
            ksort($bulan);

            return [
                'mulai' => $r + 1,
                'no' => $no ?? 1,
                'variabel' => $variabel ?? 2,
                'definisi' => $definisi ?? 4,
                'skala' => $skala,
                'bulan' => $bulan,
                'akhir' => $akhir,
            ];
        }

        return null;
    }

    private function teks(mixed $v): ?string
    {
        if ($v === null || is_bool($v)) {
            return null;
        }

        $t = trim(preg_replace('/\s+/u', ' ', (string) $v));

        return $t === '' ? null : $t;
    }

    /** "1.Manajemen  Inti" -> "Manajemen Inti", "1.1. Tatanan Sehat" -> "Tatanan Sehat". */
    private function buangNomor(string $t): string
    {
        $tanpa = trim(preg_replace('/^\s*\d+(\s*\.\s*\d+)*\s*\.?\s*/u', '', $t));

        return $tanpa === '' ? $t : $tanpa;
    }
}
