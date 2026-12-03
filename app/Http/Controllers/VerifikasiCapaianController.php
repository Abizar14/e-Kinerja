<?php

namespace App\Http\Controllers;

use App\Models\Capaian;
use App\Support\Bulan;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Tim Mutu memeriksa angka yang sudah dikirim PJ, lalu menguncinya.
 * Setelah terkunci, PJ tidak bisa mengubah angka bulan itu lagi.
 */
class VerifikasiCapaianController extends Controller
{
    public function verifikasi(Request $request, Capaian $capaian): RedirectResponse
    {
        Gate::authorize('verifikasi-capaian');

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:300'],
        ]);

        $capaian->fill([
            'status' => 'terverifikasi',
            'terkunci' => true,
            'diverifikasi_oleh' => Auth::id(),
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $data['catatan'] ?? null,
        ])->save();

        return back()->with('pesan',
            'Capaian '.$capaian->indikator->kode.' bulan '.Bulan::nama((int) $capaian->bulan)
            .' sudah diverifikasi dan dikunci.'
        );
    }

    /** Membuka kunci agar PJ bisa memperbaiki angkanya. */
    public function bukaKunci(Request $request, Capaian $capaian): RedirectResponse
    {
        Gate::authorize('kunci-capaian');

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:300'],
        ]);

        $capaian->fill([
            'status' => 'terkirim',
            'terkunci' => false,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
            'catatan_verifikasi' => $data['catatan'],
        ])->save();

        // PRD R8: data terkunci hanya dibuka dengan alasan dan tercatat di log.
        Catat::tulis('buka_kunci_capaian', 'capaian', $capaian->id, [
            'indikator' => $capaian->indikator->kode,
            'bulan' => (int) $capaian->bulan,
            'alasan' => $data['catatan'],
        ]);

        return back()->with('pesan',
            'Kunci capaian '.$capaian->indikator->kode.' bulan '
            .Bulan::nama((int) $capaian->bulan).' sudah dibuka. PJ dapat memperbaiki angkanya.'
        );
    }

    /** Verifikasi seluruh baris satu bulan sekaligus. */
    public function verifikasiBulan(Request $request): RedirectResponse
    {
        Gate::authorize('verifikasi-capaian');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $baris = Capaian::query()
            ->where('bulan', $data['bulan'])
            ->where('status', 'terkirim')
            ->whereHas('indikator', fn ($q) => $q->where('tahun', $data['tahun']))
            ->get();

        foreach ($baris as $satu) {
            $satu->fill([
                'status' => 'terverifikasi',
                'terkunci' => true,
                'diverifikasi_oleh' => Auth::id(),
                'diverifikasi_pada' => now(),
            ])->save();
        }

        Catat::tulis('verifikasi_bulan', 'capaian', null, [
            'tahun' => (int) $data['tahun'],
            'bulan' => (int) $data['bulan'],
            'jumlah' => $baris->count(),
        ]);

        return back()->with('pesan', $baris->isEmpty()
            ? 'Tidak ada angka bulan '.Bulan::nama((int) $data['bulan']).' yang menunggu verifikasi.'
            : $baris->count().' indikator bulan '.Bulan::nama((int) $data['bulan']).' diverifikasi dan dikunci.'
        );
    }
}
