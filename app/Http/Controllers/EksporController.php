<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Catat;
use App\Support\DataRekap;
use App\Support\EksporRekap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Unduh rekap SPM, mutu, dan PKP sebagai berkas Excel. */
class EksporController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        return view('ekspor.index', [
            'tahun' => (int) ($request->query('tahun') ?: Setting::tahunAktif()),
            'daftarTahun' => DataRekap::daftarTahun(),
            'jenis' => EksporRekap::JENIS,
        ]);
    }

    public function unduh(Request $request, string $jenis): BinaryFileResponse
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());
        abort_unless($tahun >= 2000 && $tahun <= 2100, 404);

        $ekspor = new EksporRekap($tahun);
        $jalur = tempnam(sys_get_temp_dir(), 'ekspor');
        $ekspor->buat($jenis)->simpan($jalur);

        Catat::tulis('unduh', 'ekspor', null, ['jenis' => strtoupper($jenis), 'tahun' => $tahun]);

        return response()
            ->download($jalur, $ekspor->namaBerkas($jenis), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }
}
