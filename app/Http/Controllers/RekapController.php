<?php

namespace App\Http\Controllers;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use App\Support\Rekap;
use App\Support\RekapPkp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rekap tahunan: SPM, indikator mutu, dan PKP.
 *
 * Halaman ini hanya membaca, tidak mengubah apa pun. Semua pengguna yang
 * sudah masuk boleh melihatnya, termasuk Dinkes.
 */
class RekapController extends Controller
{
    /** Rekap 12 indikator Standar Pelayanan Minimal sepanjang tahun. */
    public function spm(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());

        $baris = $this->susun($tahun, 'SPM');

        // Pembanding tahun sebelumnya: cukup totalnya saja, per kode indikator.
        $tahunLalu = [];
        foreach ($this->susun($tahun - 1, 'SPM') as $satu) {
            $tahunLalu[$satu['indikator']->kode] = $satu['total'];
        }

        return view('rekap.spm', [
            'baris' => $baris,
            'tahun' => $tahun,
            'tahunLalu' => $tahunLalu,
            'daftarTahun' => $this->daftarTahun(),
        ]);
    }

    /** Rekap indikator mutu, dikelompokkan per kelompok dan tingkat. */
    public function mutu(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());

        $baris = $this->susun($tahun, 'MUTU');

        // Kelompokkan per kelompok (Klaster 1-5, PPI, Keselamatan Pasien,
        // K3), diurutkan seperti di Excel dan PRD F1.3.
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

        return view('rekap.mutu', [
            'kelompok' => $kelompok,
            'tahun' => $tahun,
            'daftarTahun' => $this->daftarTahun(),
            'bisaVerifikasi' => Gate::allows('verifikasi-capaian'),
        ]);
    }

    /** Penilaian Kinerja Puskesmas: cakupan per klaster dan variabel. */
    public function pkp(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());

        return view('rekap.pkp', [
            'rekap' => RekapPkp::susun($tahun),
            'tahun' => $tahun,
            'daftarTahun' => $this->daftarTahun(),
        ]);
    }

    /**
     * Susun rekap seluruh indikator berlabel tertentu pada satu tahun.
     * Semua capaian diambil sekali, lalu dibagi per indikator.
     */
    private function susun(int $tahun, string $label): array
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

    private function daftarTahun(): array
    {
        return Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all();
    }
}
