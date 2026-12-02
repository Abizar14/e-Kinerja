<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Setting;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Alur penetapan indikator: Draf -> Diusulkan -> Ditetapkan.
 *
 *   Usulkan   : admin, tim_mutu, atau kapus
 *   Tetapkan  : hanya kapus, dan target tidak boleh kosong (kecuali tipe skor)
 *   Kembalikan: kapus atau admin, wajib memberi catatan
 */
class PenetapanController extends Controller
{
    public function usulkan(Indikator $indikator): RedirectResponse
    {
        Gate::authorize('usulkan', $indikator);

        $indikator->forceFill([
            'status' => 'diusulkan',
            'catatan_status' => 'Diusulkan oleh '.auth()->user()->username.' pada '.now()->format('d-m-Y H:i').'.',
        ])->save();

        return back()->with('pesan', 'Indikator '.$indikator->kode.' diusulkan untuk ditetapkan.');
    }

    public function tetapkan(Indikator $indikator): RedirectResponse
    {
        Gate::authorize('tetapkan', $indikator);

        $this->simpanPenetapan($indikator);

        return back()->with('pesan', 'Indikator '.$indikator->kode.' berhasil ditetapkan.');
    }

    public function kembalikan(Request $request, Indikator $indikator): RedirectResponse
    {
        Gate::authorize('kembalikan', $indikator);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [], ['catatan' => 'catatan']);

        $indikator->forceFill([
            'status' => 'draf',
            'ditetapkan_oleh' => null,
            'ditetapkan_pada' => null,
            'catatan_status' => 'Dikembalikan ke draf oleh '.$request->user()->username
                .' pada '.now()->format('d-m-Y H:i').'. Catatan: '.$data['catatan'],
        ])->save();

        return back()->with('pesan', 'Indikator '.$indikator->kode.' dikembalikan ke draf.');
    }

    /** Usulkan semua indikator draf pada satu tahun (admin atau tim mutu). */
    public function usulkanSemua(Request $request): RedirectResponse
    {
        Gate::authorize('usulkan-indikator');

        $tahun = (int) ($request->input('tahun') ?: Setting::tahunAktif());

        $daftar = Indikator::query()->tahun($tahun)->where('status', 'draf')->where('aktif', true)->get();

        DB::transaction(function () use ($daftar, $request) {
            foreach ($daftar as $indikator) {
                $indikator->forceFill([
                    'status' => 'diusulkan',
                    'catatan_status' => 'Diusulkan bersama-sama oleh '.$request->user()->username
                        .' pada '.now()->format('d-m-Y H:i').'.',
                ])->save();
            }
        });

        Catat::tulis('usulkan_massal', 'indikator', null, ['tahun' => $tahun, 'jumlah' => $daftar->count()]);

        return back()->with('pesan', $daftar->count().' indikator draf berhasil diusulkan.');
    }

    /** Tetapkan semua indikator yang berstatus diusulkan (hanya kapus). */
    public function tetapkanSemua(Request $request): RedirectResponse
    {
        Gate::authorize('tetapkan-indikator');

        $tahun = (int) ($request->input('tahun') ?: Setting::tahunAktif());

        $daftar = Indikator::query()->tahun($tahun)->where('status', 'diusulkan')->where('aktif', true)->get();

        $berhasil = 0;
        $dilewati = [];

        DB::transaction(function () use ($daftar, &$berhasil, &$dilewati) {
            foreach ($daftar as $indikator) {
                if ($indikator->targetWajib() && $indikator->target === null) {
                    $dilewati[] = $indikator->kode;

                    continue;
                }

                $this->simpanPenetapan($indikator);
                $berhasil++;
            }
        });

        Catat::tulis('tetapkan_massal', 'indikator', null, [
            'tahun' => $tahun,
            'berhasil' => $berhasil,
            'dilewati' => implode(', ', $dilewati),
        ]);

        return back()
            ->with('pesan', $berhasil.' indikator berhasil ditetapkan.')
            ->with('peringatan', $dilewati === []
                ? null
                : count($dilewati).' indikator dilewati karena target masih kosong: '.implode(', ', $dilewati));
    }

    private function simpanPenetapan(Indikator $indikator): void
    {
        $indikator->forceFill([
            'status' => 'ditetapkan',
            'ditetapkan_oleh' => auth()->id(),
            'ditetapkan_pada' => now(),
            'catatan_status' => 'Ditetapkan oleh '.auth()->user()->username.' pada '.now()->format('d-m-Y H:i').'.',
        ])->save();
    }
}
