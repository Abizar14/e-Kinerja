<?php

namespace Database\Seeders;

use App\Models\Kelompok;
use Illuminate\Database\Seeder;

/** Klaster 1-5 dan kelompok lintas klaster. */
class KelompokSeeder extends Seeder
{
    public const DAFTAR = [
        ['kode' => 'K1', 'nama' => 'Klaster 1 - Manajemen', 'jenis' => 'klaster', 'urutan' => 1],
        ['kode' => 'K2', 'nama' => 'Klaster 2 - Ibu dan Anak', 'jenis' => 'klaster', 'urutan' => 2],
        ['kode' => 'K3', 'nama' => 'Klaster 3 - Usia Dewasa dan Lansia', 'jenis' => 'klaster', 'urutan' => 3],
        ['kode' => 'K4', 'nama' => 'Klaster 4 - Penanggulangan Penyakit Menular', 'jenis' => 'klaster', 'urutan' => 4],
        ['kode' => 'K5', 'nama' => 'Klaster 5 - Lintas Klaster', 'jenis' => 'klaster', 'urutan' => 5],
        ['kode' => 'PPI', 'nama' => 'Pencegahan dan Pengendalian Infeksi', 'jenis' => 'lintas', 'urutan' => 6],
        ['kode' => 'KP', 'nama' => 'Keselamatan Pasien', 'jenis' => 'lintas', 'urutan' => 7],
        ['kode' => 'K3L', 'nama' => 'Kesehatan dan Keselamatan Kerja', 'jenis' => 'lintas', 'urutan' => 8],
        ['kode' => 'UKMP', 'nama' => 'UKM Pengembangan', 'jenis' => 'lintas', 'urutan' => 9],
    ];

    public function run(): void
    {
        foreach (self::DAFTAR as $baris) {
            Kelompok::updateOrCreate(['kode' => $baris['kode']], $baris);
        }
    }
}
