<?php

namespace App\Support;

/**
 * Pembuat kata sandi sementara.
 * Huruf dan angka yang mudah tertukar (b g i l o q s z 0 1) tidak dipakai
 * supaya tidak salah dibaca saat dicetak lalu diketik ulang.
 */
class SandiSementara
{
    private const HURUF = 'acdefhjkmnprtuvwxy';

    private const ANGKA = '23456789';

    /** Format "abcd-2345": empat huruf, tanda hubung, empat angka. */
    public static function buat(): string
    {
        return self::ambil(self::HURUF, 4).'-'.self::ambil(self::ANGKA, 4);
    }

    /** Sandi acak untuk akun admin pertama, panjang 12 karakter. */
    public static function panjang(int $panjang = 12): string
    {
        return self::ambil(self::HURUF.self::ANGKA, $panjang);
    }

    private static function ambil(string $kumpulan, int $jumlah): string
    {
        $hasil = '';
        $batas = strlen($kumpulan) - 1;

        for ($i = 0; $i < $jumlah; $i++) {
            $hasil .= $kumpulan[random_int(0, $batas)];
        }

        return $hasil;
    }
}
