<?php

namespace App\Support;

use App\Models\User;

/**
 * Pembuat username dari nama pegawai.
 * Contoh: "Anisha Sagita, S.Kep" -> "anisha.sagita"
 */
class NamaPengguna
{
    /** Gelar yang dibuang bila muncul sebagai satu kata utuh. */
    private const GELAR = [
        'dr', 'drg', 'drh', 'dra', 'drs', 'prof', 'ns', 'h', 'hj', 'apt', 'bdn',
        'skm', 'sst', 'amd', 'amk', 'akg', 'str', 'se', 'si', 'mm', 'mkes', 'mph',
        'skep', 'skeb', 'sgz', 'sfarm', 'ssi', 'str keb', 'spd', 'mars', 'sptk',
    ];

    /** Bersihkan nama lalu ambil dua kata pertama. */
    public static function dari(string $nama): string
    {
        // Buang gelar yang biasanya ditulis setelah tanda koma.
        $bersih = explode(',', $nama)[0];

        // Buang keterangan dalam tanda kurung, mis. "Setiana (Kutilang)".
        $bersih = preg_replace('/\([^)]*\)/', ' ', $bersih) ?? $bersih;

        $kata = preg_split('/\s+/', trim($bersih)) ?: [];
        $dipakai = [];

        foreach ($kata as $satu) {
            $polos = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $satu) ?? '');

            if ($polos === '') {
                continue;
            }

            // Kata bergelar, mis. "dr." atau "S.Kep", dibuang.
            $bergelar = in_array($polos, self::GELAR, true)
                || (str_contains($satu, '.') && strlen($polos) <= 6);

            if ($bergelar) {
                continue;
            }

            $dipakai[] = $polos;

            if (count($dipakai) === 2) {
                break;
            }
        }

        if ($dipakai === []) {
            // Nama hanya berisi gelar; pakai apa pun yang tersisa.
            $polos = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $nama) ?? '');
            $dipakai = [$polos !== '' ? $polos : 'pengguna'];
        }

        return implode('.', $dipakai);
    }

    /**
     * Seperti dari(), tetapi menambahkan angka bila username sudah terpakai.
     * $sudahDipakai berisi username yang dibuat pada proses yang sama.
     */
    public static function unik(string $nama, array $sudahDipakai = []): string
    {
        $dasar = self::dari($nama);
        $calon = $dasar;
        $nomor = 1;

        while (in_array($calon, $sudahDipakai, true) || User::where('username', $calon)->exists()) {
            $nomor++;
            $calon = $dasar.$nomor;
        }

        return $calon;
    }
}
