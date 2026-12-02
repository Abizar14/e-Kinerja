<?php

namespace App\Support;

/**
 * Pembaca dan penulis angka gaya Indonesia.
 *
 * Aturan membaca (lihat tes di tests/Unit/AngkaTest.php):
 *   "85,5"     -> 85.5     (koma selalu tanda desimal)
 *   "1.234,5"  -> 1234.5   (ada koma, maka titik dianggap pemisah ribuan)
 *   "20.195"   -> 20195    (satu titik dengan tepat 3 angka di belakang = ribuan)
 *   "85.5"     -> 85.5     (satu titik dengan 1-2 angka di belakang = desimal)
 *   "1.234.567"-> 1234567  (lebih dari satu titik = ribuan)
 *
 * Catatan: karena "20.195" dibaca 20195, tulislah pecahan dengan koma
 * (mis. "0,25") agar tidak salah dibaca.
 */
class Angka
{
    /** Ubah tulisan angka menjadi float. Kembalikan null bila kosong/tidak sah. */
    public static function parse(mixed $nilai): ?float
    {
        if ($nilai === null || $nilai === '' || $nilai === []) {
            return null;
        }

        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }

        if (! is_string($nilai)) {
            return null;
        }

        // Buang spasi (termasuk spasi tak-terputus), tanda persen, dan pemisah lain.
        $teks = preg_replace('/[\s\x{00A0}%]/u', '', $nilai) ?? '';
        $teks = str_replace(["'", '_'], '', $teks);

        if ($teks === '') {
            return null;
        }

        // Tangkap tanda minus di depan, lalu sisakan hanya angka, titik, dan koma.
        $negatif = str_starts_with($teks, '-');
        $teks = ltrim($teks, '+-');
        $teks = preg_replace('/[^0-9.,]/', '', $teks) ?? '';

        if ($teks === '' || ! preg_match('/[0-9]/', $teks)) {
            return null;
        }

        $jumlahTitik = substr_count($teks, '.');
        $jumlahKoma = substr_count($teks, ',');

        if ($jumlahKoma > 0 && $jumlahTitik > 0) {
            // Tanda yang muncul paling akhir adalah tanda desimal.
            $desimal = strrpos($teks, ',') > strrpos($teks, '.') ? ',' : '.';
            $ribuan = $desimal === ',' ? '.' : ',';
            $teks = str_replace($ribuan, '', $teks);
            $teks = str_replace($desimal, '.', $teks);
        } elseif ($jumlahKoma > 0) {
            // Hanya koma: satu koma = desimal, lebih dari satu = pemisah ribuan.
            $teks = $jumlahKoma === 1
                ? str_replace(',', '.', $teks)
                : str_replace(',', '', $teks);
        } elseif ($jumlahTitik === 1) {
            // Satu titik: 3 angka di belakang berarti ribuan, selain itu desimal.
            $belakang = substr($teks, strrpos($teks, '.') + 1);
            $depan = substr($teks, 0, strrpos($teks, '.'));
            if (strlen($belakang) === 3 && $depan !== '' && ctype_digit($belakang)) {
                $teks = $depan.$belakang;
            }
        } elseif ($jumlahTitik > 1) {
            $teks = str_replace('.', '', $teks);
        }

        if (! is_numeric($teks)) {
            return null;
        }

        return $negatif ? -1 * (float) $teks : (float) $teks;
    }

    /**
     * Tampilkan angka dengan titik ribuan dan koma desimal.
     * $desimal null berarti otomatis: tampilkan sampai 2 angka di belakang koma
     * tanpa nol yang tidak perlu.
     */
    public static function format(mixed $nilai, ?int $desimal = null, string $kosong = '-'): string
    {
        $angka = self::parse($nilai);

        if ($angka === null) {
            return $kosong;
        }

        if ($desimal === null) {
            $dibulatkan = round($angka, 2);
            $desimal = 0;
            if (abs($dibulatkan - round($dibulatkan, 1)) > 0.0000001) {
                $desimal = 2;
            } elseif (abs($dibulatkan - round($dibulatkan)) > 0.0000001) {
                $desimal = 1;
            }
            $angka = $dibulatkan;
        }

        return number_format($angka, $desimal, ',', '.');
    }

    /** Tampilkan sebagai persen, mis. 85.5 -> "85,5%". */
    public static function persen(mixed $nilai, ?int $desimal = null, string $kosong = '-'): string
    {
        $hasil = self::format($nilai, $desimal, $kosong);

        return $hasil === $kosong ? $kosong : $hasil.'%';
    }
}
