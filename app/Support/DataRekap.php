<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;

/**
 * Data rekap tahunan yang dipakai bersama oleh halaman rekap dan ekspor
 * Excel, supaya angka di layar dan di berkas selalu sama.
 */
class DataRekap
{
    /**
     * Rekap seluruh indikator aktif berlabel tertentu pada satu tahun.
     * Semua capaian diambil sekali, lalu dibagi per indikator.
     */
    public static function indikator(int $tahun, string $label): array
    {
        $daftar = Indikator::query()
            ->with(['kelompok', 'pj'])
            ->tahun($tahun)
            ->label($label)
            ->where('aktif', true)
            ->urut()
            ->get();

        if ($daftar->isEmpty()) {
            return [];
        }

        $capaian = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->get()
            ->groupBy('indikator_id');

        return $daftar
            ->map(fn (Indikator $satu) => Rekap::indikator($satu, $capaian->get($satu->id) ?? collect()))
            ->all();
    }

    /**
     * Kelompokkan rekap indikator mutu per kelompok (Klaster 1-5, PPI,
     * Keselamatan Pasien, K3), diurutkan seperti di Excel dan PRD F1.3.
     */
    public static function mutuPerKelompok(array $baris): array
    {
        $kelompok = [];
        $urutan = [];
        foreach ($baris as $satu) {
            $indikator = $satu['indikator'];
            $judul = $indikator->kelompok->nama ?? 'Tanpa kelompok';

            if ($indikator->tingkat_mutu === 'puskesmas') {
                $judul .= ' (tingkat puskesmas)';
            }

            $kelompok[$judul][] = $satu;
            $urutan[$judul] = $indikator->kelompok->urutan ?? PHP_INT_MAX;
        }

        uksort($kelompok, fn ($a, $b) => [$urutan[$a], $a] <=> [$urutan[$b], $b]);

        return $kelompok;
    }

    /** Angka pembanding status SPM: persen setahun, atau persen terhadap sasaran. */
    public static function angkaSpm(array $rekap): ?float
    {
        return $rekap['indikator']->tipe_input === 'rasio_bulanan'
            ? $rekap['total']
            : ($rekap['persen_riil'] ?? $rekap['persen_dkk']);
    }

    /** Tahun yang punya indikator, untuk pilihan tahun. */
    public static function daftarTahun(): array
    {
        return Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all();
    }
}
