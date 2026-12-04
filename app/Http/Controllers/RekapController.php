<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\DataRekap;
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

        $baris = DataRekap::indikator($tahun, 'SPM');

        // Pembanding tahun sebelumnya: cukup totalnya saja, per kode indikator.
        $tahunLalu = [];
        foreach (DataRekap::indikator($tahun - 1, 'SPM') as $satu) {
            $tahunLalu[$satu['indikator']->kode] = $satu['total'];
        }

        return view('rekap.spm', [
            'baris' => $baris,
            'tahun' => $tahun,
            'tahunLalu' => $tahunLalu,
            'daftarTahun' => DataRekap::daftarTahun(),
        ]);
    }

    /** Rekap indikator mutu, dikelompokkan per kelompok dan tingkat. */
    public function mutu(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());

        $baris = DataRekap::indikator($tahun, 'MUTU');

        $kelompok = DataRekap::mutuPerKelompok($baris);

        return view('rekap.mutu', [
            'kelompok' => $kelompok,
            'tahun' => $tahun,
            'daftarTahun' => DataRekap::daftarTahun(),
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
            'manajemen' => RekapPkp::manajemen($tahun),
            'tahun' => $tahun,
            'daftarTahun' => DataRekap::daftarTahun(),
        ]);
    }
}
