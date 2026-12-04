<?php

namespace App\Support;

use App\Enums\Peran;

/**
 * Daftar izin (ability) beserta peran yang boleh melakukannya.
 * Dipakai AppServiceProvider untuk mendaftarkan Gate satu per satu,
 * sehingga semua aturan hak akses terkumpul di satu tempat.
 */
class HakAkses
{
    public const IZIN = [
        // Melihat data master: semua peran boleh.
        'lihat-data' => ['admin', 'kapus', 'tim_mutu', 'pj_klaster', 'pj_program', 'pj_keuangan', 'petugas', 'dinkes'],

        // Pegawai dan akun
        'kelola-pegawai' => ['admin'],
        'kelola-akun' => ['admin'],

        // Indikator
        'kelola-indikator' => ['admin', 'tim_mutu'],
        'usulkan-indikator' => ['admin', 'tim_mutu', 'kapus'],
        'tetapkan-indikator' => ['kapus'],
        'kembalikan-draf' => ['admin', 'kapus'],
        'salin-tahun' => ['admin'],
        'ubah-sasaran' => ['admin', 'tim_mutu', 'pj_klaster'],

        // Data master lain
        'kelola-lokasi' => ['admin'],
        'kelola-kelompok' => ['admin'],
        'kelola-tautan' => ['admin', 'tim_mutu'],
        'kelola-minilokakarya' => ['admin', 'tim_mutu', 'kapus'],

        // Menu admin
        'lihat-cek-data' => ['admin', 'kapus'],
        'kelola-cek-data' => ['admin', 'kapus'],
        'lihat-log' => ['admin', 'kapus'],
        'kelola-pengaturan' => ['admin'],

        // Fase 1: pengisian capaian bulanan dan pemeriksaannya.
        // Siapa yang boleh mengisi indikator TERTENTU masih dibatasi lagi oleh
        // CapaianPolicy, yaitu hanya PJ indikator itu (selain Admin/Tim Mutu).
        'isi-capaian' => ['admin', 'tim_mutu', 'pj_klaster', 'pj_program', 'petugas'],
        'verifikasi-capaian' => ['admin', 'tim_mutu'],
        'kunci-capaian' => ['admin', 'tim_mutu'],
    ];

    /** Semua nama izin. */
    public static function daftar(): array
    {
        return array_keys(self::IZIN);
    }

    /** Peran yang boleh memakai sebuah izin. */
    public static function peranUntuk(string $izin): array
    {
        return self::IZIN[$izin] ?? [];
    }

    /** Pastikan setiap peran pada daftar izin memang terdaftar di enum Peran. */
    public static function periksaKonsistensi(): void
    {
        $sah = Peran::semuaKode();
        foreach (self::IZIN as $izin => $peran) {
            foreach ($peran as $kode) {
                if (! in_array($kode, $sah, true)) {
                    throw new \LogicException("Peran '{$kode}' pada izin '{$izin}' tidak dikenal.");
                }
            }
        }
    }
}
