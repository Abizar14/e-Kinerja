<?php

namespace App\Policies;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use App\Models\User;
use App\Support\Bulan;
use Illuminate\Auth\Access\Response;

/**
 * Siapa boleh mengisi dan memeriksa capaian bulanan.
 *
 * Tiga lapis pemeriksaan:
 * 1. Peran  - lewat Gate "isi-capaian" (lihat App\Support\HakAkses)
 * 2. Orang  - PJ hanya boleh indikator yang jadi tanggung jawabnya
 * 3. Waktu  - lewat batas tanggal input pada Pengaturan
 */
class CapaianPolicy
{
    /** Apakah pengguna ini PJ indikator tersebut. */
    public static function adalahPj(User $user, Indikator $indikator): bool
    {
        if ($user->pegawai_id === null) {
            return false;
        }

        return $indikator->pj()->where('pegawai.id', $user->pegawai_id)->exists();
    }

    /**
     * Bolehkah mengisi angka indikator ini untuk bulan tertentu.
     */
    public function isi(User $user, Indikator $indikator, int $bulan): Response
    {
        if (! $user->punyaPeran('admin', 'tim_mutu', 'pj_klaster', 'pj_program', 'petugas')) {
            return Response::deny('Peran Anda tidak berhak mengisi capaian.');
        }

        if ($indikator->status !== 'ditetapkan') {
            return Response::deny('Indikator ini belum ditetapkan Kepala Puskesmas, jadi capaiannya belum bisa diisi.');
        }

        if (! $indikator->aktif) {
            return Response::deny('Indikator ini sudah tidak aktif.');
        }

        if (self::belumBerjalan((int) $indikator->tahun, $bulan)) {
            return Response::deny('Bulan '.Bulan::nama($bulan).' '.$indikator->tahun.' belum berjalan, jadi angkanya belum bisa diisi.');
        }

        // Admin dan Tim Mutu boleh membantu mengisi indikator mana pun,
        // termasuk setelah batas tanggal, karena merekalah yang memperbaiki.
        $pembantu = $user->punyaPeran('admin', 'tim_mutu');

        if (! $pembantu && ! self::adalahPj($user, $indikator)) {
            return Response::deny('Anda bukan penanggung jawab indikator ini.');
        }

        if (! $pembantu && ! self::masihDalamBatas($indikator->tahun, $bulan)) {
            return Response::deny(
                'Batas pengisian bulan '.Bulan::nama($bulan).' sudah lewat. Hubungi Admin atau Tim Mutu.'
            );
        }

        return Response::allow();
    }

    /** Bolehkah mengubah baris yang sudah ada. */
    public function ubah(User $user, Capaian $capaian): Response
    {
        $izin = $this->isi($user, $capaian->indikator, (int) $capaian->bulan);

        if ($izin->denied()) {
            return $izin;
        }

        if (! $capaian->bolehDiubahPj() && ! $user->punyaPeran('admin', 'tim_mutu')) {
            return Response::deny('Angka bulan ini sudah diverifikasi Tim Mutu dan terkunci.');
        }

        return Response::allow();
    }

    public function verifikasi(User $user): Response
    {
        return $user->punyaPeran('admin', 'tim_mutu')
            ? Response::allow()
            : Response::deny('Hanya Admin dan Tim Mutu yang boleh memverifikasi capaian.');
    }

    /**
     * Apakah bulan tersebut masih dalam batas waktu pengisian.
     *
     * Aturannya: angka bulan N diisi paling lambat tanggal "batas_input_tanggal"
     * pada bulan N+1. Contoh dengan batas tanggal 5: angka Januari ditutup
     * tanggal 5 Februari.
     */
    public static function masihDalamBatas(int $tahun, int $bulan): bool
    {
        $batas = (int) Setting::ambil('batas_input_tanggal', 5);

        // Akhir masa pengisian: tanggal batas pada bulan berikutnya.
        $tutup = now()->setDate($tahun, $bulan, 1)
            ->addMonthNoOverflow()
            ->setDay(min($batas, 28))
            ->endOfDay();

        return now()->lessThanOrEqualTo($tutup);
    }

    /** Bulan yang belum dimulai (mis. Januari tahun depan) tidak bisa diisi. */
    public static function belumBerjalan(int $tahun, int $bulan): bool
    {
        return now()->setDate($tahun, $bulan, 1)->startOfDay()->isAfter(now()->startOfMonth());
    }

    /** Bulan yang sedang berjalan dan belum selesai. */
    public static function bulanBerjalan(int $tahun, int $bulan): bool
    {
        return $tahun === now()->year && $bulan === now()->month;
    }

    /**
     * Bulan yang sedang dilaporkan: bulan lalu untuk tahun berjalan,
     * Desember untuk tahun yang sudah lewat. Dipakai sebagai bulan bawaan
     * halaman input, karena angka sebulan diisi setelah bulannya selesai.
     */
    public static function bulanLapor(int $tahun): int
    {
        if ($tahun < now()->year) {
            return 12;
        }

        if ($tahun > now()->year) {
            return 1;
        }

        return max(1, now()->month - 1);
    }

    /** Keterangan singkat batas waktu, untuk ditampilkan di halaman. */
    public static function keteranganBatas(int $tahun, int $bulan): string
    {
        $batas = (int) Setting::ambil('batas_input_tanggal', 5);

        $tutup = now()->setDate($tahun, $bulan, 1)
            ->addMonthNoOverflow()
            ->setDay(min($batas, 28));

        return 'Batas pengisian: '.$tutup->translatedFormat('j F Y');
    }
}
