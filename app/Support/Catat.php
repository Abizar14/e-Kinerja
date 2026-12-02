<?php

namespace App\Support;

use App\Models\LogAktivitas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Penulis log aktivitas. Dipakai controller dan observer model.
 * Matikan sementara dengan Catat::$aktif = false, mis. saat seeding.
 */
class Catat
{
    public static bool $aktif = true;

    public static function tulis(string $aksi, string $objek, ?int $objekId = null, array $detail = []): void
    {
        if (! self::$aktif) {
            return;
        }

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'objek' => $objek,
            'objek_id' => $objekId,
            'detail' => $detail === [] ? null : json_encode($detail, JSON_UNESCAPED_UNICODE),
            'ip' => Request::ip(),
            'created_at' => now(),
        ]);
    }

    /** Susun detail "lama -> baru" dari perubahan sebuah model. */
    public static function perubahan(array $lama, array $baru, array $kecuali = []): array
    {
        $kecuali = array_merge($kecuali, ['updated_at', 'created_at', 'password', 'remember_token']);
        $detail = [];

        foreach ($baru as $kolom => $nilaiBaru) {
            if (in_array($kolom, $kecuali, true)) {
                continue;
            }

            $nilaiLama = $lama[$kolom] ?? null;

            if ((string) $nilaiLama !== (string) $nilaiBaru) {
                $detail[$kolom] = ['lama' => $nilaiLama, 'baru' => $nilaiBaru];
            }
        }

        return $detail;
    }

    /** Jalankan sesuatu tanpa menulis log (dipakai seeder). */
    public static function tanpaLog(callable $aksi): mixed
    {
        $sebelum = self::$aktif;
        self::$aktif = false;

        try {
            return $aksi();
        } finally {
            self::$aktif = $sebelum;
        }
    }
}
