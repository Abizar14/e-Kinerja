<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use App\Models\Setting;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman "Data perlu dicek": nama yang belum dikenali, indikator tanpa PJ,
 * dan indikator tanpa target.
 */
class CekDataController extends Controller
{
    public function index(): View
    {
        Gate::authorize('lihat-cek-data');

        $tahun = Setting::tahunAktif();

        return view('cekdata.index', [
            'tahun' => $tahun,
            'belumCocok' => NamaBelumCocok::query()->belumSelesai()->orderBy('alias')->get(),
            'sudahSelesai' => NamaBelumCocok::query()
                ->with(['pegawai', 'penyelesai'])
                ->where('selesai', true)
                ->orderByDesc('diselesaikan_pada')
                ->limit(50)
                ->get(),
            'pegawaiAktif' => Pegawai::query()->aktif()->orderBy('nama')->get(),
            'indikatorTanpaPj' => Indikator::query()->with('kelompok')
                ->tahun($tahun)->where('aktif', true)->tanpaPj()->urut()->get(),
            'indikatorTanpaTarget' => Indikator::query()->with('kelompok')
                ->tahun($tahun)->where('aktif', true)->tanpaTarget()->urut()->get(),
            'bisaUbah' => Gate::allows('kelola-cek-data'),
        ]);
    }

    /** Cocokkan sebuah nama dengan pegawai; alias ikut ditambahkan. */
    public function cocokkan(Request $request, NamaBelumCocok $nama): RedirectResponse
    {
        Gate::authorize('kelola-cek-data');

        $data = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
        ], [], ['pegawai_id' => 'pegawai']);

        $pegawai = Pegawai::findOrFail($data['pegawai_id']);
        $pemilik = PegawaiAlias::pemilik($nama->alias);

        if ($pemilik && $pemilik->id !== $pegawai->id) {
            return back()->withErrors([
                'pegawai_id' => 'Alias "'.$nama->alias.'" sudah dipakai oleh '.$pemilik->nama.'.',
            ]);
        }

        DB::transaction(function () use ($nama, $pegawai, $pemilik, $request) {
            if ($pemilik === null) {
                $pegawai->alias()->create(['alias' => $nama->alias]);
            }

            $nama->update([
                'pegawai_id' => $pegawai->id,
                'selesai' => true,
                'diselesaikan_oleh' => $request->user()->id,
                'diselesaikan_pada' => now(),
                'keterangan' => $nama->keterangan,
            ]);
        });

        Catat::tulis('cocokkan_nama', 'nama_belum_cocok', $nama->id, [
            'alias' => $nama->alias,
            'pegawai' => $pegawai->nama,
        ]);

        return back()->with('pesan', 'Nama "'.$nama->alias.'" dicocokkan dengan '.$pegawai->nama.'.');
    }

    /** Tandai nama ini bukan pegawai, mis. nama mitra atau salah tulis. */
    public function bukanPegawai(Request $request, NamaBelumCocok $nama): RedirectResponse
    {
        Gate::authorize('kelola-cek-data');

        $nama->update([
            'pegawai_id' => null,
            'selesai' => true,
            'diselesaikan_oleh' => $request->user()->id,
            'diselesaikan_pada' => now(),
            'keterangan' => trim(($nama->keterangan ? $nama->keterangan.' ' : '').'(ditandai bukan pegawai)'),
        ]);

        Catat::tulis('tandai_bukan_pegawai', 'nama_belum_cocok', $nama->id, ['alias' => $nama->alias]);

        return back()->with('pesan', 'Nama "'.$nama->alias.'" ditandai bukan pegawai.');
    }
}
