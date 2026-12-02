<?php

namespace App\Support;

use App\Models\Indikator;
use App\Models\Lokasi;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use App\Models\Setting;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar "Kesiapan data master" untuk halaman Beranda.
 * Setiap baris berisi: judul, jumlah yang perlu dilengkapi, dan tautan.
 */
class Kesiapan
{
    public static function baris(?int $tahun = null): array
    {
        $tahun ??= Setting::tahunAktif();

        return [
            self::satu(
                'Indikator belum punya PJ',
                Indikator::query()->tahun($tahun)->where('aktif', true)->tanpaPj()->count(),
                route('indikator.index', ['tahun' => $tahun, 'tanpa_pj' => 1]),
                'Tetapkan penanggung jawab agar capaian bisa diisi pada Fase 1.',
                'lihat-data'
            ),
            self::satu(
                'Indikator belum punya target',
                Indikator::query()->tahun($tahun)->where('aktif', true)->tanpaTarget()->count(),
                route('indikator.index', ['tahun' => $tahun, 'tanpa_target' => 1]),
                'Target wajib diisi sebelum indikator dapat ditetapkan.',
                'lihat-data'
            ),
            self::satu(
                'Indikator kumulatif belum punya sasaran',
                Indikator::query()->tahun($tahun)->where('aktif', true)->tanpaSasaran()->count(),
                route('sasaran.index', ['tahun' => $tahun]),
                'Isi sasaran riil atau sasaran DKK pada halaman Sasaran.',
                'lihat-data'
            ),
            self::satu(
                'Nama belum dicocokkan',
                NamaBelumCocok::query()->belumSelesai()->count(),
                route('cekdata.index'),
                'Cocokkan nama dari data lama dengan pegawai yang benar.',
                'lihat-cek-data'
            ),
            self::satu(
                'Pegawai aktif belum punya akun',
                Pegawai::query()->aktif()->whereDoesntHave('user')->count(),
                route('pegawai.index', ['akun' => 'belum']),
                'Buat akun agar pegawai dapat masuk aplikasi.',
                'lihat-data'
            ),
            self::satu(
                'Lokasi belum punya kelurahan',
                Lokasi::query()->tanpaKelurahan()->count(),
                route('lokasi.index', ['tanpa_kelurahan' => 1]),
                'Lengkapi kelurahan agar rekap wilayah benar.',
                'lihat-data'
            ),
        ];
    }

    /** Jumlah seluruh hal yang masih perlu dilengkapi. */
    public static function totalPerluDilengkapi(?int $tahun = null): int
    {
        return array_sum(array_column(self::baris($tahun), 'jumlah'));
    }

    /**
     * Satu baris kesiapan.
     *
     * $izin menentukan siapa yang boleh membuka tautannya. Tanpa ini, petugas
     * melihat tautan "Lihat" yang berujung ke halaman 403.
     */
    private static function satu(
        string $judul,
        int $jumlah,
        string $tautan,
        string $penjelasan,
        string $izin = 'lihat-data'
    ): array {
        return [
            'judul' => $judul,
            'jumlah' => $jumlah,
            'beres' => $jumlah === 0,
            'status' => $jumlah === 0 ? 'Beres' : 'Perlu dilengkapi',
            'tautan' => $tautan,
            'penjelasan' => $penjelasan,
            'izin' => $izin,
            'bisaBuka' => Gate::allows($izin),
        ];
    }
}
