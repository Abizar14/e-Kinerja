<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Setting;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Menyalin indikator dari satu tahun ke tahun berikutnya.
 * Hasil salinan selalu berstatus draf dan sasarannya dikosongkan,
 * karena sasaran tahun baru biasanya berbeda.
 */
class SalinTahunController extends Controller
{
    public function form(): View
    {
        Gate::authorize('salin-tahun');

        $tahunAda = Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all();
        $tahunAktif = Setting::tahunAktif();

        return view('indikator.salin-tahun', [
            'tahunAda' => $tahunAda,
            'dari' => $tahunAda === [] ? $tahunAktif : max($tahunAda),
            'ke' => ($tahunAda === [] ? $tahunAktif : max($tahunAda)) + 1,
        ]);
    }

    public function salin(Request $request): RedirectResponse
    {
        Gate::authorize('salin-tahun');

        $data = $request->validate([
            'dari' => ['required', 'integer', 'between:2000,2100'],
            'ke' => ['required', 'integer', 'between:2000,2100', 'different:dari'],
        ], [
            'ke.different' => 'Tahun tujuan harus berbeda dari tahun sumber.',
        ], [
            'dari' => 'tahun sumber',
            'ke' => 'tahun tujuan',
        ]);

        $dari = (int) $data['dari'];
        $ke = (int) $data['ke'];

        $sumber = Indikator::query()->tahun($dari)->where('aktif', true)->urut()->get();

        if ($sumber->isEmpty()) {
            return back()->withErrors(['dari' => 'Tidak ada indikator aktif pada tahun '.$dari.'.']);
        }

        $kodeSudahAda = Indikator::query()->tahun($ke)->pluck('kode')->all();

        $disalin = 0;
        $dilewati = [];

        DB::transaction(function () use ($sumber, $ke, $kodeSudahAda, &$disalin, &$dilewati) {
            foreach ($sumber as $lama) {
                // Kode yang sudah ada di tahun tujuan tidak disalin ulang.
                if (in_array($lama->kode, $kodeSudahAda, true)) {
                    $dilewati[] = $lama->kode;

                    continue;
                }

                $baru = $lama->replicate([
                    'ditetapkan_oleh', 'ditetapkan_pada', 'catatan_status',
                    'sasaran_riil', 'sasaran_dkk',
                ]);

                $baru->tahun = $ke;
                $baru->status = 'draf';
                $baru->ditetapkan_oleh = null;
                $baru->ditetapkan_pada = null;
                $baru->sasaran_riil = null;
                $baru->sasaran_dkk = null;
                $baru->catatan_status = 'Disalin dari tahun '.$lama->tahun.' oleh '.auth()->user()->username
                    .' pada '.now()->format('d-m-Y H:i').'.';
                $baru->save();

                // Label ikut disalin.
                $baru->aturLabel($lama->daftarLabel());

                // PJ ikut disalin, tetapi hanya pegawai yang masih aktif.
                $pjAktif = $lama->pj()->where('aktif', true)->pluck('pegawai.id')->all();
                $baru->pj()->sync($pjAktif);

                $disalin++;
            }
        });

        Catat::tulis('salin_tahun', 'indikator', null, [
            'dari' => $dari,
            'ke' => $ke,
            'disalin' => $disalin,
            'dilewati' => implode(', ', $dilewati),
        ]);

        return redirect()->route('indikator.index', ['tahun' => $ke])
            ->with('pesan', $disalin.' indikator berhasil disalin ke tahun '.$ke.' sebagai draf.')
            ->with('peringatan', $dilewati === []
                ? null
                : count($dilewati).' kode dilewati karena sudah ada di tahun '.$ke.': '.implode(', ', $dilewati));
    }
}
