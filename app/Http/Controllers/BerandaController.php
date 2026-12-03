<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\Tautan;
use App\Support\Dasbor;
use App\Support\Kesiapan;
use App\Support\TugasBeranda;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman Beranda: ringkasan singkat dan kesiapan data master. */
class BerandaController extends Controller
{
    public function __invoke(): View
    {
        $tahun = Setting::tahunAktif();

        $idSpm = DB::table('indikator_label')->where('label', 'SPM')->pluck('indikator_id');
        $idPkp = DB::table('indikator_label')->where('label', 'PKP')->pluck('indikator_id');

        $spm = Indikator::query()->tahun($tahun)->whereIn('id', $idSpm);
        $spmJuga = Indikator::query()->tahun($tahun)->whereIn('id', $idSpm)->whereIn('id', $idPkp);

        $pegawaiAktif = Pegawai::query()->aktif()->count();
        $pegawaiBerakun = Pegawai::query()->aktif()->whereHas('user')->count();

        return view('beranda.index', [
            'tahun' => $tahun,
            'tugas' => TugasBeranda::untuk(auth()->user(), $tahun),
            'mutu' => Dasbor::mutu($tahun),
            'kelengkapan' => Dasbor::kelengkapan($tahun),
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
