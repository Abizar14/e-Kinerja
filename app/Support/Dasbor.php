<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Policies\CapaianPolicy;

/**
 * Angka ringkas untuk grafik di Beranda: status indikator mutu bulan yang
 * sedang dilaporkan, tren persentase tercapai per bulan, dan kelengkapan
 * pengisian.
 */
class Dasbor
{
    /**
     * @return array{
     *   bulan: int,
     *   status: array{tercapai: int, mendekati: int, kurang: int, belum: int},
     *   jumlah: int,
     *   tren: array<int, array{persen: float|null, terisi: int}>,
     *   terisi: int,
     *   aktif: int,
     * }
     */
    public static function mutu(int $tahun, ?int $bulan = null, ?int $kelompokId = null): array
    {
        $bulanLapor = $bulan ?? CapaianPolicy::bulanLapor($tahun);

        $indikator = Indikator::query()
            ->tahun($tahun)
            ->label('MUTU')
            ->where('aktif', true)
            ->where('status', 'ditetapkan')
            ->when($kelompokId, fn ($q) => $q->where('kelompok_id', $kelompokId))
            ->get()
            ->keyBy('id');

        $capaian = Capaian::query()
            ->whereIn('indikator_id', $indikator->keys())
            ->get()
            ->groupBy('bulan');

        $status = ['tercapai' => 0, 'mendekati' => 0, 'kurang' => 0, 'belum' => 0];
        $tren = [];

        foreach (range(1, 12) as $bulan) {
            $hitung = ['tercapai' => 0, 'mendekati' => 0, 'kurang' => 0];

            foreach ($capaian->get($bulan, collect()) as $baris) {
                $hasil = $baris->nilai === null
                    ? null
                    : Rekap::status($indikator[$baris->indikator_id], (float) $baris->nilai);

                if ($hasil !== null) {
                    $hitung[$hasil]++;
                }
            }

            $dinilai = array_sum($hitung);
            $tren[$bulan] = [
                'persen' => $dinilai > 0 ? round($hitung['tercapai'] / $dinilai * 100, 1) : null,
                'terisi' => $dinilai,
            ];

            if ($bulan === $bulanLapor) {
                $status = $hitung + ['belum' => max(0, $indikator->count() - $dinilai)];
            }
        }

        return [
            'bulan' => $bulanLapor,
            'status' => $status,
            'jumlah' => $indikator->count(),
            'tren' => $tren,
        ];
    }

    /** Persentase indikator aktif yang sudah diisi untuk bulan yang dilaporkan. */
    public static function kelengkapan(int $tahun, ?int $bulan = null): array
    {
        $bulan ??= CapaianPolicy::bulanLapor($tahun);

        $id = Indikator::query()
            ->tahun($tahun)
            ->where('aktif', true)
            ->where('status', 'ditetapkan')
            ->pluck('id');

        $terisi = Capaian::query()
            ->whereIn('indikator_id', $id)
            ->where('bulan', $bulan)
            ->count();

        $terverifikasi = Capaian::query()
            ->whereIn('indikator_id', $id)
            ->where('bulan', $bulan)
            ->where('status', 'terverifikasi')
            ->count();

        return [
            'bulan' => $bulan,
            'aktif' => $id->count(),
            'terisi' => $terisi,
            'terverifikasi' => $terverifikasi,
            'persen' => $id->isEmpty() ? 0.0 : round($terisi / $id->count() * 100, 1),
        ];
    }

    /** Waktu setempat (WIB bawaan) untuk sapaan dan tanggal di layar. */
    public static function sekarang(): \Illuminate\Support\Carbon
    {
        return now()->setTimezone(config('ekinerja.zona_waktu', 'Asia/Jakarta'));
    }

    /** Sapaan menurut jam sekarang. */
    public static function sapaan(): string
    {
        $jam = (int) self::sekarang()->format('G');

        return match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
