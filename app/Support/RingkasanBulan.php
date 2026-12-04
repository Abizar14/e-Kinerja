<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Policies\CapaianPolicy;
use Illuminate\Support\Collection;

/**
 * Ringkasan satu bulan untuk bahan minilokakarya dan dashboard:
 * SPM sampai bulan ini, indikator mutu bulan ini, nilai PKP sampai bulan
 * ini, indikator di bawah target, dan indikator yang belum diisi.
 */
class RingkasanBulan
{
    public function __construct(public readonly int $tahun, public readonly int $bulan) {}

    /** Indikator aktif dan ditetapkan berlabel tertentu, beserta PJ. */
    private function indikator(string $label, ?int $kelompokId = null): Collection
    {
        return Indikator::query()
            ->with(['kelompok', 'pj'])
            ->tahun($this->tahun)
            ->label($label)
            ->where('aktif', true)
            ->where('status', 'ditetapkan')
            ->when($kelompokId, fn ($q) => $q->where('kelompok_id', $kelompokId))
            ->urut()
            ->get();
    }

    /** Capaian Januari sampai bulan ini, dikelompokkan per indikator. */
    private function capaian(Collection $indikator): Collection
    {
        return Capaian::query()
            ->whereIn('indikator_id', $indikator->pluck('id'))
            ->where('bulan', '<=', $this->bulan)
            ->get()
            ->groupBy('indikator_id');
    }

    /**
     * SPM: jumlah bulan ini, kumulatif sampai bulan ini, dan persen terhadap
     * sasaran setahun. Pembandingnya target proporsional: target x bulan/12
     * (mis. Juni = 50% dari target 100%).
     */
    public function spm(?int $kelompokId = null): array
    {
        $daftar = $this->indikator('SPM', $kelompokId);
        $capaian = $this->capaian($daftar);
        $baris = [];

        foreach ($daftar as $indikator) {
            $milik = $capaian->get($indikator->id) ?? collect();
            $bulanIni = $milik->firstWhere('bulan', $this->bulan);
            $rasio = $indikator->tipe_input === 'rasio_bulanan';

            if ($rasio) {
                $rekap = Rekap::indikator($indikator, $milik);
                $persen = $rekap['total'];
                $kumulatif = null;
                $sasaran = null;
                $targetBanding = $indikator->target;
            } else {
                $kumulatif = (float) $milik->sum(fn (Capaian $c) => (float) $c->pembilang);
                $sasaran = $indikator->sasaran_riil ?? $indikator->sasaran_dkk;
                $persen = $sasaran > 0 ? round($kumulatif / $sasaran * 100, 2) : null;
                $targetBanding = $indikator->target === null ? null : round($indikator->target * $this->bulan / 12, 2);
            }

            $baris[] = [
                'indikator' => $indikator,
                'bulan_ini' => $bulanIni?->terisi() ? (float) ($rasio ? $bulanIni->nilai : $bulanIni->pembilang) : null,
                'kumulatif' => $kumulatif,
                'sasaran' => $sasaran,
                'persen' => $persen,
                'target_banding' => $targetBanding,
                'status' => self::statusBanding($persen, $targetBanding, $indikator->operator),
                'analisa' => $bulanIni?->analisa,
                'rtl' => $bulanIni?->rtl,
            ];
        }

        $persenAda = array_filter(array_column($baris, 'persen'), fn ($p) => $p !== null);

        return [
            'baris' => $baris,
            // Rata-rata capaian terhadap sasaran setahun, tiap indikator paling tinggi 100%.
            'rata_rata' => $persenAda === [] ? null
                : round(array_sum(array_map(fn ($p) => min(100, $p), $persenAda)) / count($persenAda), 1),
            'hitung' => collect($baris)->countBy(fn ($b) => $b['status'] ?? 'belum')->all(),
        ];
    }

    /** Indikator mutu: angka bulan ini terhadap target. */
    public function mutu(?int $kelompokId = null): array
    {
        $daftar = $this->indikator('MUTU', $kelompokId);
        $capaian = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', $this->bulan)
            ->get()
            ->keyBy('indikator_id');

        $baris = [];
        foreach ($daftar as $indikator) {
            $c = $capaian->get($indikator->id);
            $nilai = $c?->nilai === null ? null : (float) $c->nilai;

            $baris[] = [
                'indikator' => $indikator,
                'capaian' => $c,
                'nilai' => $nilai,
                'status' => Rekap::status($indikator, $nilai),
                'analisa' => $c?->analisa,
                'rtl' => $c?->rtl,
            ];
        }

        $perKelompok = collect($baris)->groupBy(fn ($b) => $b['indikator']->kelompok->nama ?? 'Tanpa kelompok')
            ->sortBy(fn ($isi) => $isi->first()['indikator']->kelompok->urutan ?? PHP_INT_MAX);

        return [
            'baris' => $baris,
            'per_kelompok' => $perKelompok,
            'hitung' => collect($baris)->countBy(fn ($b) => $b['status'] ?? 'belum')->all(),
        ];
    }

    /** Nilai PKP per klaster memakai angka Januari sampai bulan ini. */
    public function pkp(): array
    {
        return RekapPkp::susun($this->tahun, $this->bulan);
    }

    /** Nilai Klaster 1 (manajemen, skor 0-10) memakai skor sampai bulan ini. */
    public function manajemen(): array
    {
        return RekapPkp::manajemen($this->tahun, $this->bulan);
    }

    /**
     * Indikator yang belum punya angka bulan ini.
     * "terlambat" bila batas pengisian sudah lewat.
     */
    public function belumDiisi(?int $kelompokId = null): array
    {
        $daftar = Indikator::query()
            ->with(['kelompok', 'pj'])
            ->tahun($this->tahun)
            ->where('aktif', true)
            ->where('status', 'ditetapkan')
            ->when($kelompokId, fn ($q) => $q->where('kelompok_id', $kelompokId))
            ->whereNotIn('id', Capaian::query()->where('bulan', $this->bulan)->select('indikator_id'))
            ->urut()
            ->get();

        // Hanya indikator yang dipakai di salah satu rekap.
        $berlabel = \Illuminate\Support\Facades\DB::table('indikator_label')
            ->whereIn('label', ['SPM', 'MUTU', 'PKP'])
            ->pluck('indikator_id')
            ->flip();
        $daftar = $daftar->filter(fn (Indikator $i) => isset($berlabel[$i->id]))->values();

        return [
            'daftar' => $daftar,
            'terlambat' => ! CapaianPolicy::masihDalamBatas($this->tahun, $this->bulan)
                && ! CapaianPolicy::belumBerjalan($this->tahun, $this->bulan),
            'batas' => CapaianPolicy::keteranganBatas($this->tahun, $this->bulan),
            // Dikelompokkan per PJ supaya mudah ditagih di rapat.
            'per_pj' => $daftar->groupBy(fn (Indikator $i) => $i->pj->isEmpty()
                ? 'Belum ada PJ'
                : $i->pj->pluck('nama')->implode(', '))
                ->sortBy(fn ($isi, $pj) => [$pj === 'Belum ada PJ' ? 1 : 0, $pj]),
        ];
    }

    /** Indikator merah: SPM dan mutu dengan status "kurang". */
    public static function merah(array $spm, array $mutu): array
    {
        return array_values(array_merge(
            array_filter($spm['baris'], fn ($b) => $b['status'] === 'kurang'),
            array_filter($mutu['baris'], fn ($b) => $b['status'] === 'kurang'),
        ));
    }

    /** Warna status terhadap target pembanding (aturan R4). */
    public static function statusBanding(?float $angka, ?float $target, string $operator = '>='): ?string
    {
        if ($angka === null || $target === null) {
            return null;
        }

        if ($operator === '<=') {
            if ($angka <= $target) {
                return 'tercapai';
            }

            return ($target > 0 && $angka <= $target / Rekap::BATAS_MENDEKATI) ? 'mendekati' : 'kurang';
        }

        if ($angka >= $target) {
            return 'tercapai';
        }

        return $angka >= $target * Rekap::BATAS_MENDEKATI ? 'mendekati' : 'kurang';
    }
}
