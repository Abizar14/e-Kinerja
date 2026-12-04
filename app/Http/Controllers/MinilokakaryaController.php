<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Minilokakarya;
use App\Models\Setting;
use App\Policies\CapaianPolicy;
use App\Support\Bulan;
use App\Support\Catat;
use App\Support\RingkasanBulan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Bahan minilokakarya bulanan (PRD F2.5): satu halaman per bulan berisi
 * capaian SPM, indikator mutu, nilai PKP, indikator di bawah target beserta
 * analisa dan RTL, indikator yang belum diisi, dan catatan rapat.
 * Halaman ini dirancang agar rapi saat dicetak atau disimpan sebagai PDF.
 */
class MinilokakaryaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());
        $bulan = Bulan::sah($request->query('bulan')) ? (int) $request->query('bulan') : CapaianPolicy::bulanLapor($tahun);

        $ringkasan = new RingkasanBulan($tahun, $bulan);
        $spm = $ringkasan->spm();
        $mutu = $ringkasan->mutu();

        return view('minilokakarya.index', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'namaBulan' => Bulan::nama($bulan),
            'daftarTahun' => Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all(),
            'spm' => $spm,
            'mutu' => $mutu,
            'pkp' => $ringkasan->pkp(),
            'manajemen' => $ringkasan->manajemen(),
            'merah' => RingkasanBulan::merah($spm, $mutu),
            'belum' => $ringkasan->belumDiisi(),
            'catatan' => Minilokakarya::query()->with('pengubah')->firstOrNew(['tahun' => $tahun, 'bulan' => $bulan]),
            'bisaUbahCatatan' => Gate::allows('kelola-minilokakarya'),
            'dicetak' => now()->setTimezone(config('ekinerja.zona_waktu', 'Asia/Jakarta')),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-minilokakarya');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tanggal_rapat' => ['nullable', 'date'],
            'tempat' => ['nullable', 'string', 'max:150'],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'notulen' => ['nullable', 'string', 'max:20000'],
            'program_baru' => ['nullable', 'string', 'max:5000'],
            'kesepakatan' => ['nullable', 'string', 'max:10000'],
        ], [], [
            'tanggal_rapat' => 'tanggal rapat',
            'program_baru' => 'program baru',
        ]);

        $catatan = Minilokakarya::query()->firstOrNew(['tahun' => $data['tahun'], 'bulan' => $data['bulan']]);
        $lama = $catatan->exists ? $catatan->only(array_keys($data)) : [];
        $catatan->fill($data + ['diubah_oleh' => $request->user()->id]);
        $catatan->save();

        Catat::tulis($lama === [] ? 'tambah' : 'ubah', 'minilokakarya', $catatan->id, [
            'bulan' => Bulan::nama((int) $data['bulan']).' '.$data['tahun'],
        ]);

        return redirect()
            ->route('minilokakarya.index', ['tahun' => $data['tahun'], 'bulan' => $data['bulan']])
            ->with('pesan', 'Catatan minilokakarya '.Bulan::nama((int) $data['bulan']).' '.$data['tahun'].' tersimpan.')
            ->withFragment('catatan');
    }
}
