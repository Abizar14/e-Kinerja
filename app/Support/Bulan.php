<?php

namespace App\Support;

/** Nama bulan dan pengelompokan triwulan dalam Bahasa Indonesia. */
class Bulan
{
    public const NAMA = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const SINGKAT = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Ags', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /** Bulan-bulan yang masuk tiap triwulan. */
    public const TRIWULAN = [
        1 => [1, 2, 3],
        2 => [4, 5, 6],
        3 => [7, 8, 9],
        4 => [10, 11, 12],
    ];

    public static function nama(int $bulan): string
    {
        return self::NAMA[$bulan] ?? '-';
    }

    public static function singkat(int $bulan): string
    {
        return self::SINGKAT[$bulan] ?? '-';
    }

    /** Triwulan tempat sebuah bulan berada. */
    public static function triwulan(int $bulan): int
    {
        return (int) ceil($bulan / 3);
    }

    public static function semester(int $bulan): int
    {
        return $bulan <= 6 ? 1 : 2;
    }

    public static function sah(mixed $bulan): bool
    {
        return is_numeric($bulan) && (int) $bulan >= 1 && (int) $bulan <= 12;
    }
}
