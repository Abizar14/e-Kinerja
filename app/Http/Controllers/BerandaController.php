<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\Tautan;
use App\Support\Dasbor;
use App\Policies\CapaianPolicy;
use App\Support\Kesiapan;
use App\Support\RekapPkp;
use App\Support\RingkasanBulan;
use App\Support\TugasBeranda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman Beranda: dashboard kinerja (SPM, mutu, PKP, indikator yang perlu
 * perhatian) dengan filter bulan dan klaster, tugas sesuai peran, dan
 * kesiapan data master.
 */
class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tahun = Setting::tahunAktif();

        // Filter dashboard. Bulan bawaan = bulan yang sedang dilaporkan.
        $bulan = (int) $request->query('bulan');
        $bulan = $bulan >= 1 && $bulan <= 12 ? $bulan : CapaianPolicy::bulanLapor($tahun);
        $daftarKelompok = Kelompok::query()->urut()->get(['id', 'kode', 'nama']);
        $kelompok = $daftarKelompok->firstWhere('id', (int) $request->query('klaster'));

        $ringkas = new RingkasanBulan($tahun, $bulan);
        $ringkasSpm = $ringkas->spm($kelompok?->id);
        $mutuBulan = $ringkas->mutu($kelompok?->id);
        $pkp = $ringkas->pkp();
        if ($kelompok !== null && in_array($kelompok->kode, RekapPkp::KLASTER, true)) {
            $pkpKlaster = collect($pkp['klaster'])->firstWhere('kode', $kelompok->kode);
            $pkp = ['nilai' => $pkpKlaster['nilai'] ?? null, 'kategori' => $pkpKlaster['kategori'] ?? null, 'judul' => $kelompok->nama];
        } else {
            $pkp = ['nilai' => $pkp['nilai'], 'kategori' => $pkp['kategori'], 'judul' => null];
        }

        $idSpm = DB::table('indikator_label')->where('label', 'SPM')->pluck('indikator_id');
        $idPkp = DB::table('indikator_label')->where('label', 'PKP')->pluck('indikator_id');

        $spm = Indikator::query()->tahun($tahun)->whereIn('id', $idSpm);
        $spmJuga = Indikator::query()->tahun($tahun)->whereIn('id', $idSpm)->whereIn('id', $idPkp);

        $pegawaiAktif = Pegawai::query()->aktif()->count();
        $pegawaiBerakun = Pegawai::query()->aktif()->whereHas('user')->count();

        return view('beranda.index', [
            'tahun' => $tahun,
            'tugas' => TugasBeranda::untuk(auth()->user(), $tahun),
            'mutu' => Dasbor::mutu($tahun, $bulan, $kelompok?->id),
            'kelengkapan' => Dasbor::kelengkapan($tahun, $bulan),
            'bulan' => $bulan,
            'daftarKelompok' => $daftarKelompok,
            'kelompok' => $kelompok,
            'ringkasSpm' => $ringkasSpm,
            'mutuBulan' => $mutuBulan,
            'pkp' => $pkp,
            'merah' => RingkasanBulan::merah($ringkasSpm, $mutuBulan),
            'belum' => $ringkas->belumDiisi($kelompok?->id),
            'pegawaiSaya' => auth()->user()->pegawai_id,
            'hak' => TugasBeranda::hak(auth()->user()),
            'jumlahSpm' => $spm->count(),
            'jumlahSpmPkp' => $spmJuga->count(),
            'jumlahMutu' => Indikator::query()->tahun($tahun)->label('MUTU')->count(),
            'statusIndikator' => [
                'ditetapkan' => Indikator::query()->tahun($tahun)->where('status', 'ditetapkan')->count(),
                'diusulkan' => Indikator::query()->tahun($tahun)->where('status', 'diusulkan')->count(),
                'draf' => Indikator::query()->tahun($tahun)->where('status', 'draf')->count(),
            ],
            'pegawaiAktif' => $pegawaiAktif,
            'pegawaiBerakun' => $pegawaiBerakun,
            'kesiapan' => Kesiapan::baris($tahun),
            'tautan' => Tautan::perKelompok(),
            'bisaKelolaTautan' => Gate::allows('kelola-tautan'),
            'aktivitas' => LogAktivitas::query()->with('user')->orderByDesc('id')->limit(8)->get(),
        ]);
    }
}
