<?php

namespace App\Support;

/**
 * Membaca lembar Penilaian Kinerja Puskesmas (PKP) dari berkas Excel.
 *
 * Bentuk lembar yang dikenali (Klaster 2-5 dan UKM Pengembangan):
 * - baris judul berisi "JENIS KEGIATAN", "DEFINISI", "SATUAN", "SASARAN",
 *   "ANALISA", "HAMBATAN", "RTL";
 * - baris di bawahnya berisi "PEMBILANG", "PENYEBUT", "Abs", "%", nama
 *   bulan Jan-Des, lalu "Abs" lagi untuk jumlah setahun.
 * Letak kolom dicari dari tulisan judulnya, jadi kolom yang bergeser
 * (seperti lembar pengembangan) tetap terbaca.
 *
 * Susunan bertingkat ditebak dari kolom nomor:
 * - "I", "II", ...            : tingkat 1
 * - angka di kolom NO          : tingkat 2
 * - judul di kolom kegiatan    : tingkat 0 (bila tanpa nomor) atau 3
 * - baris yang berisi angka    : indikator (daun)
 * Baris yang hanya berisi definisi lanjutan ditempel ke indikator di atasnya.
 *
 * Kelas ini hanya membaca; tidak menyentuh basis data.
 */
class BacaPkp
{
    /** Lembar yang dibaca dan kode kelompoknya. */
    public const LEMBAR = [
        'Klaster 2' => 'K2',
        'Klaster 3' => 'K3',
        'Klaster 4' => 'K4',
        'Klaster 5' => 'K5',
        'pengembangan' => 'UKMP',
    ];

    private const BULAN = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6,
        'jul' => 7, 'agt' => 8, 'agu' => 8, 'ags' => 8, 'sep' => 9, 'okt' => 10,
        'nov' => 11, 'des' => 12,
    ];

    private const ROMAWI = '/^(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII)$/';

    public function __construct(private BacaXlsx $xlsx) {}

    /**
     * Baca semua lembar PKP yang dikenali.
     *
     * @return array{indikator: array<int, array>, lembar: array<string, string>, dilewati: string[]}
     */
    public function baca(): array
    {
        $hasil = ['indikator' => [], 'lembar' => [], 'dilewati' => []];
        $ada = [];

        foreach ($this->xlsx->namaSheet() as $nama) {
            $ada[mb_strtolower(trim($nama))] = $nama;
        }

        foreach (self::LEMBAR as $lembar => $kode) {
            $asli = $ada[mb_strtolower($lembar)] ?? null;

            if ($asli === null) {
                $hasil['dilewati'][] = "Lembar \"{$lembar}\" tidak ada di berkas.";

                continue;
            }

            $daun = $this->bacaLembar($asli, $kode);

            if ($daun === null) {
                $hasil['dilewati'][] = "Lembar \"{$asli}\": baris judul (JENIS KEGIATAN) tidak ditemukan.";

                continue;
            }

            $hasil['lembar'][$asli] = $kode;
            array_push($hasil['indikator'], ...$daun);
        }

        return $hasil;
    }

    /** Baca satu lembar. Null bila bentuknya tidak dikenali. */
    public function bacaLembar(string $lembar, string $kodeKelompok): ?array
    {
        $isi = $this->xlsx->isiSheet($lembar);
        $kolom = $this->cariKolom($isi);

        if ($kolom === null) {
            return null;
        }

        $tumpukan = [];   // [tingkat, judul]
        $daun = [];
        $terakhir = null; // indeks daun terakhir, untuk definisi lanjutan
        $barisAkhir = $isi === [] ? 0 : max(array_keys($isi));

        for ($r = $kolom['mulai']; $r <= $barisAkhir; $r++) {
            $sel = $isi[$r] ?? [];

            if ($sel === []) {
                continue;
            }

            $no = $this->teks($sel[$kolom['no']] ?? null);
            $noAngka = $this->angka($sel[$kolom['no']] ?? null);
            $keg = $sel[$kolom['kegiatan']] ?? null;
            $kegTeks = $this->judul($keg);
            $nama = $this->judul($sel[$kolom['nama']] ?? null);
            $definisi = $this->teks($sel[$kolom['definisi']] ?? null);

            // Baris penutup: "Total Nilai Kinerja ...", "Rata-rata Kinerja ...".
            foreach ([$nama, $kegTeks] as $t) {
                if ($t !== null && preg_match('/^(total\s+nilai|rata\s*-?\s*rata\s+kinerja|hasil\s+rata)/i', $t)) {
                    break 2;
                }
            }

            $adaData = $this->adaData($sel, $kolom);

            // Indikator: ada angka dan ada nama.
            $judulDaun = $nama ?? ($this->angka($keg) === null ? $kegTeks : null);
            if ($adaData && $judulDaun === null && $definisi !== null && $kegTeks === null) {
                $judulDaun = $this->buangNomor($definisi);
                $definisi = null;
            }

            if ($adaData && $judulDaun !== null) {
                $daun[] = $this->susunDaun($sel, $kolom, $lembar, $kodeKelompok, $r, $judulDaun, $definisi, $tumpukan);
                $terakhir = array_key_last($daun);

                continue;
            }

            // Baris tanpa judul: definisi lanjutan atau rincian angka.
            if ($nama === null && $kegTeks === null) {
                if ($no !== null && $noAngka === null && ! preg_match(self::ROMAWI, $no)) {
                    // Judul lembar, mis. "KLASTER 2". Tidak masuk susunan.
                    continue;
                }

                if ($terakhir !== null && ! $adaData) {
                    $tambahan = array_filter([$definisi, $this->teks($sel[$kolom['pembilang']] ?? null)]);
                    if ($tambahan !== []) {
                        $daun[$terakhir]['definisi'] = trim(($daun[$terakhir]['definisi'] ?? '')."\n".implode("\n", $tambahan));
                    }
                }

                continue;
            }

            // Judul kelompok.
            [$tingkat, $judul] = $this->tingkatJudul($no, $noAngka, $keg, $this->teks($keg), $nama);

            while ($tumpukan !== [] && end($tumpukan)[0] >= $tingkat) {
                array_pop($tumpukan);
            }

            $tumpukan[] = [$tingkat, $judul];
            $terakhir = null;
        }

        return $daun;
    }

    /** Cari baris judul dan letak setiap kolom. */
    private function cariKolom(array $isi): ?array
    {
        foreach ($isi as $r => $sel) {
            $kegiatan = null;
            foreach ($sel as $k => $v) {
                if (is_string($v) && preg_match('/JENIS\s+KEGIATAN/i', $v)) {
                    $kegiatan = $k;
                }
            }

            if ($kegiatan === null) {
                continue;
            }

            $kolom = [
                'no' => 1, 'kegiatan' => $kegiatan, 'nama' => $kegiatan + 1,
                'definisi' => null, 'pembilang' => null, 'penyebut' => null, 'satuan' => null,
                'sasaran' => null, 'abs' => null, 'persen' => null, 'total' => null,
                'analisa' => null, 'hambatan' => null, 'rtl' => null, 'bulan' => [],
            ];

            foreach ($sel as $k => $v) {
                $t = mb_strtoupper(trim((string) $v));
                if ($t === 'NO') {
                    $kolom['no'] = $k;
                } elseif (str_starts_with($t, 'DEFINISI')) {
                    $kolom['definisi'] = $k;
                } elseif ($t === 'SATUAN') {
                    $kolom['satuan'] = $k;
                } elseif (str_starts_with($t, 'SASARAN')) {
                    $kolom['sasaran'] = $k;
                } elseif (str_starts_with($t, 'ANALISA')) {
                    $kolom['analisa'] = $k;
                } elseif (str_starts_with($t, 'HAMBATAN')) {
                    $kolom['hambatan'] = $k;
                } elseif ($t === 'RTL') {
                    $kolom['rtl'] = $k;
                }
            }

            foreach ($isi[$r + 1] ?? [] as $k => $v) {
                $t = mb_strtolower(trim((string) $v));
                if ($t === 'pembilang') {
                    $kolom['pembilang'] = $k;
                } elseif ($t === 'penyebut') {
                    $kolom['penyebut'] = $k;
                } elseif ($t === 'abs') {
                    if ($kolom['bulan'] === []) {
                        $kolom['abs'] ??= $k;
                    } else {
                        $kolom['total'] ??= $k;
                    }
                } elseif ($t === '%') {
                    $kolom['persen'] ??= $k;
                } elseif (isset(self::BULAN[mb_substr($t, 0, 3)])) {
                    $kolom['bulan'][self::BULAN[mb_substr($t, 0, 3)]] = $k;
                }
            }

            if ($kolom['definisi'] === $kolom['nama'] || count($kolom['bulan']) < 12) {
                return null;
            }

            // Lewati baris nomor kolom (1, 2, 3, ...) di bawah judul.
            $mulai = $r + 2;
            $nomor = $isi[$mulai] ?? [];
            if ($this->angka($nomor[$kolom['no']] ?? null) === 1.0 && $this->angka($nomor[$kegiatan] ?? null) === 2.0) {
                $mulai++;
            }

            $kolom['mulai'] = $mulai;

            return $kolom;
        }

        return null;
    }

    /** Baris berisi angka indikator (sasaran, target, atau capaian bulanan). */
    private function adaData(array $sel, array $kolom): bool
    {
        foreach (['sasaran', 'abs', 'persen'] as $k) {
            if ($kolom[$k] !== null && $this->kosong($sel[$kolom[$k]] ?? null) === false && $this->angkaAtauPersen($sel[$kolom[$k]]) !== null) {
                return true;
            }
        }

        foreach ($kolom['bulan'] as $k) {
            if (! $this->kosong($sel[$k] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /** Tingkat dan judul untuk baris kelompok. */
    private function tingkatJudul(?string $no, ?float $noAngka, mixed $keg, ?string $kegTeks, ?string $nama): array
    {
        $judul = $kegTeks ?? $nama;

        if ($no !== null && preg_match(self::ROMAWI, $no)) {
            return [1, $kegTeks ?? $nama];
        }

        if ($noAngka !== null) {
            return [2, $kegTeks ?? $nama];
        }

        if ($this->angka($keg) !== null && $nama !== null) {
            return [3, $nama];
        }

        if ($kegTeks !== null) {
            // "09. Manajemen Krisis" ditulis di kolom kegiatan: setara nomor.
            if (preg_match('/^\d+\s*[\.\)]\s*\S/', $kegTeks)) {
                return [3, $this->buangNomor($kegTeks)];
            }

            return [0, $kegTeks];
        }

        return [3, (string) $judul];
    }

    private function susunDaun(array $sel, array $kolom, string $lembar, string $kode, int $r, string $nama, ?string $definisi, array $tumpukan): array
    {
        $ambil = fn (?int $k) => $k === null ? null : ($sel[$k] ?? null);
        $catatan = [];

        // Angka bulanan.
        $mentah = [];
        $adaTandaPersen = false;
        foreach (range(1, 12) as $b) {
            $v = $ambil($kolom['bulan'][$b] ?? null);
            if ($this->kosong($v)) {
                $mentah[$b] = null;

                continue;
            }
            if (is_string($v) && str_contains($v, '%')) {
                $adaTandaPersen = true;
            }
            $mentah[$b] = $v;
        }

        $satuan = $this->teks($ambil($kolom['satuan']));
        $terisi = array_filter($mentah, fn ($v) => $v !== null);
        $angkaTerisi = array_filter(array_map(fn ($v) => $this->angkaAtauPersen($v), $terisi), fn ($v) => $v !== null);
        $pecahan = $angkaTerisi !== []
            && max($angkaTerisi) <= 1.5
            && count(array_filter($angkaTerisi, fn ($v) => floor($v) != $v)) > 0;
        $persen = $adaTandaPersen || ($satuan !== null && preg_match('/^(%|persen)$/i', $satuan)) || $pecahan;

        $bulanan = [];
        foreach ($mentah as $b => $v) {
            if ($v === null) {
                $bulanan[$b] = null;

                continue;
            }
            $angka = $this->angkaAtauPersen($v);
            if ($angka === null) {
                $catatan[] = 'Bulan '.Bulan::nama($b).": \"{$v}\" bukan angka, dianggap kosong.";
                $bulanan[$b] = null;

                continue;
            }
            if ($persen && ! (is_string($v) && str_contains($v, '%')) && $angka <= 1.5) {
                $angka *= 100;
            }
            $bulanan[$b] = round($angka, 2);
        }

        // Target (%) dan arahnya.
        $operator = '>=';
        $target = null;
        $targetMentah = $ambil($kolom['persen']);
        if (! $this->kosong($targetMentah)) {
            if (is_string($targetMentah) && str_contains($targetMentah, '/')) {
                $catatan[] = "Target \"{$targetMentah}\" tidak bisa dibaca sebagai persen; isi target lewat aplikasi.";
            } else {
                if (is_string($targetMentah) && str_starts_with(ltrim($targetMentah), '<')) {
                    $operator = '<=';
                }
                $target = $this->angkaAtauPersen($targetMentah);
                if ($target !== null && ! (is_string($targetMentah) && str_contains($targetMentah, '%')) && $target <= 1.5) {
                    $target *= 100;
                }
                $target = $target === null ? null : round($target, 2);
            }
        }

        // Sasaran (H) dan target sasaran (I).
        $sasaran = $this->positif($ambil($kolom['sasaran']));
        $abs = $this->positif($ambil($kolom['abs']));

        if ($sasaran === null && $abs !== null) {
            if ($target !== null && $target > 0) {
                $sasaran = round($abs / ($target / 100), 2);
            } else {
                $sasaran = $abs;
                $target = 100.0;
            }
        }

        $targetAbs = null;
        if ($abs !== null && $sasaran !== null && $target !== null) {
            $hitung = $sasaran * $target / 100;
            if (abs($abs - $hitung) > max(0.01, $hitung * 0.005)) {
                $targetAbs = round($abs, 2);
            }
        }

        // Cara menghitung setahun, mengikuti rumus Excel.
        $hitung = 'jumlah';
        if ($persen) {
            $hitung = 'persen';
        } else {
            $total = $this->angka($ambil($kolom['total']));
            $jumlah = array_sum(array_filter($bulanan, fn ($v) => $v !== null));
            $akhir = null;
            foreach ($bulanan as $v) {
                if ($v !== null) {
                    $akhir = $v;
                }
            }
            if ($total !== null && $jumlah > 0 && abs($total - $jumlah) > 0.01) {
                if (abs($total - $jumlah / 12) < 0.01) {
                    $hitung = 'rata12';
                } elseif ($akhir !== null && abs($total - $akhir) < 0.01) {
                    $hitung = 'terakhir';
                }
            }
        }

        if ($sasaran === null && ! $persen) {
            $catatan[] = 'Sasaran belum ada, cakupan belum bisa dihitung.';
        } elseif (! $persen && $angkaTerisi !== [] && $sasaran < max($angkaTerisi)) {
            $catatan[] = 'Sasaran ('.Angka::format($sasaran).') lebih kecil dari capaian satu bulan ('.Angka::format(max($angkaTerisi)).').';
        }

        if ($target === null && ! str_contains(implode(' ', $catatan), 'Target')) {
            $catatan[] = 'Target belum ada.';
        }

        return [
            'lembar' => $lembar,
            'kelompok' => $kode,
            'baris' => $r,
            'jalur' => array_values(array_map(fn ($t) => $t[1], $tumpukan)),
            'nama' => $nama,
            'definisi' => $definisi,
            'pembilang' => $this->teks($ambil($kolom['pembilang'])),
            'penyebut' => $this->teks($ambil($kolom['penyebut'])),
            'satuan' => $satuan,
            'sasaran' => $sasaran,
            'target' => $target,
            'target_abs' => $targetAbs,
            'operator' => $operator,
            'persen' => $persen,
            'hitung' => $hitung,
            'bulanan' => $bulanan,
            'analisa' => $this->teks($ambil($kolom['analisa'])),
            'hambatan' => $this->teks($ambil($kolom['hambatan'])),
            'rtl' => $this->teks($ambil($kolom['rtl'])),
            'catatan' => $catatan,
        ];
    }

    // ------------------------------------------------------------------
    // Pembantu membaca sel
    // ------------------------------------------------------------------

    private function kosong(mixed $v): bool
    {
        return $v === null || $v === false || (is_string($v) && trim($v) === '');
    }

    /** Teks sel yang bukan angka murni. */
    private function teks(mixed $v): ?string
    {
        if (! is_string($v)) {
            return null;
        }

        $t = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $v) ?? '');

        if ($t === '' || is_numeric(str_replace(',', '.', $t))) {
            return null;
        }

        return $t;
    }

    /** Teks judul: nomor urut di depan ("1. ", "a. ") dibuang. */
    private function judul(mixed $v): ?string
    {
        $t = $this->teks($v);

        return $t === null ? null : $this->buangNomor($t);
    }

    private function buangNomor(string $t): string
    {
        $bersih = trim(preg_replace('/^(\d{1,2}|[a-z])\s*[\.\)]\s*(?=\S)/i', '', $t) ?? $t);

        return $bersih === '' ? $t : $bersih;
    }

    /** Angka dari sel angka; teks tidak dibaca. */
    private function angka(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }

        if (is_string($v) && is_numeric(trim($v))) {
            return (float) trim($v);
        }

        return null;
    }

    /** Angka dari sel angka atau teks seperti "97,5%", "92.27 %", "<2 %". */
    private function angkaAtauPersen(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }

        if (! is_string($v) || str_starts_with(trim($v), '#')) {
            return null;
        }

        return Angka::parse(ltrim(trim($v), '<>=≤≥ '));
    }

    private function positif(mixed $v): ?float
    {
        $a = $this->angka($v);

        return $a !== null && $a > 0 ? round($a, 2) : null;
    }
}
