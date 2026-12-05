<?php

namespace App\Http\Controllers;

use App\Models\Capaian;
use App\Support\Bulan;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tim Mutu memeriksa angka yang sudah dikirim PJ, lalu memverifikasi
 * (mengunci) atau mengembalikannya ke PJ dengan alasan.
 *
 * Verifikasi berarti angkanya benar, bukan berarti targetnya tercapai.
 * Angka di bawah target tetap boleh diverifikasi asal analisa dan rencana
 * tindak lanjutnya sudah diisi PJ.
 */
class VerifikasiCapaianController extends Controller
{
    /** Halaman pemeriksaan satu angka sebelum diverifikasi. */
    public function periksa(Capaian $capaian): View
    {
        Gate::authorize('verifikasi-capaian');

        $capaian->load(['indikator.pj', 'pengisi', 'pemeriksa']);
        $indikator = $capaian->indikator;

        $bulanLalu = Capaian::query()
            ->where('indikator_id', $indikator->id)
            ->where('bulan', '<', $capaian->bulan)
            ->orderByDesc('bulan')
            ->limit(3)
            ->get();

        return view('capaian.periksa', [
            'capaian' => $capaian,
            'indikator' => $indikator,
            'bulanLalu' => $bulanLalu,
            'bukti' => \App\Models\BuktiCapaian::query()
                ->where('indikator_id', $indikator->id)
                ->where('bulan', $capaian->bulan)
                ->orderBy('id')
                ->get(),
            'kumulatifLalu' => (float) Capaian::query()
                ->where('indikator_id', $indikator->id)
                ->where('bulan', '<', $capaian->bulan)
                ->sum('pembilang'),
        ]);
    }

    public function verifikasi(Request $request, Capaian $capaian): RedirectResponse
    {
        Gate::authorize('verifikasi-capaian');

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $indikator = $capaian->indikator;
        $kembali = $this->kembaliKeDaftar($capaian);

        if ($capaian->status !== 'terkirim') {
            return $kembali->with('peringatan',
                'Capaian '.$indikator->kode.' tidak bisa diverifikasi karena statusnya bukan "Terkirim".'
            );
        }

        if ($capaian->analisaBelumLengkap($indikator)) {
            return back()->with('peringatan',
                'Belum bisa diverifikasi: capaian '.$indikator->kode.' di bawah target, tetapi analisa atau '
                .'rencana tindak lanjutnya belum diisi PJ. Kembalikan ke PJ dengan alasan supaya dilengkapi.'
            );
        }

        $capaian->fill([
            'status' => 'terverifikasi',
            'terkunci' => true,
            'diverifikasi_oleh' => Auth::id(),
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $data['catatan'] ?? null,
        ])->save();

        return $kembali->with('pesan',
            'Capaian '.$indikator->kode.' bulan '.Bulan::nama((int) $capaian->bulan)
            .' sudah diverifikasi dan dikunci.'
        );
    }

    /** Mengembalikan angka ke PJ untuk diperbaiki. Alasan wajib. */
    public function kembalikan(Request $request, Capaian $capaian): RedirectResponse
    {
        Gate::authorize('verifikasi-capaian');

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Tulis alasan mengembalikan angka ini, supaya PJ tahu apa yang harus diperbaiki.',
        ]);

        if ($capaian->status === 'terverifikasi') {
            return back()->with('peringatan', 'Angka ini sudah terverifikasi. Buka kuncinya dulu.');
        }

        $capaian->fill([
            'status' => 'draf',
            'terkunci' => false,
            'catatan_verifikasi' => $data['catatan'],
        ])->save();

        Catat::tulis('kembalikan_capaian', 'capaian', $capaian->id, [
            'indikator' => $capaian->indikator->kode,
            'bulan' => (int) $capaian->bulan,
            'alasan' => $data['catatan'],
        ]);

        return $this->kembaliKeDaftar($capaian)->with('pesan',
            'Capaian '.$capaian->indikator->kode.' bulan '.Bulan::nama((int) $capaian->bulan)
            .' dikembalikan ke PJ dengan alasan: '.$data['catatan']
        );
    }

    /** Membuka kunci agar PJ bisa memperbaiki angkanya. */
    public function bukaKunci(Request $request, Capaian $capaian): RedirectResponse
    {
        Gate::authorize('kunci-capaian');

        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Tulis alasan membuka kunci.',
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

    /** Halaman konfirmasi sebelum memverifikasi satu bulan sekaligus. */
    public function konfirmasiBulan(Request $request): View
    {
        Gate::authorize('verifikasi-capaian');

        [$tahun, $bulan] = $this->tahunBulan($request);
        [$siap, $tertahan] = $this->pisahkan($tahun, $bulan);

        return view('capaian.verifikasi-bulan', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'siap' => $siap,
            'tertahan' => $tertahan,
        ]);
    }

    /** Verifikasi semua angka sebulan yang siap; yang belum lengkap dilewati. */
    public function verifikasiBulan(Request $request): RedirectResponse
    {
        Gate::authorize('verifikasi-capaian');

        [$tahun, $bulan] = $this->tahunBulan($request);
        [$siap, $tertahan] = $this->pisahkan($tahun, $bulan);

        foreach ($siap as $satu) {
            $satu->fill([
                'status' => 'terverifikasi',
                'terkunci' => true,
                'diverifikasi_oleh' => Auth::id(),
                'diverifikasi_pada' => now(),
                'catatan_verifikasi' => null,
            ])->save();
        }

        Catat::tulis('verifikasi_bulan', 'capaian', null, [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'jumlah' => $siap->count(),
            'dilewati' => $tertahan->count(),
        ]);

        $pesan = $siap->isEmpty()
            ? 'Tidak ada angka bulan '.Bulan::nama($bulan).' yang siap diverifikasi.'
            : $siap->count().' indikator bulan '.Bulan::nama($bulan).' diverifikasi dan dikunci.';

        return redirect()
            ->route('capaian.index', ['tahun' => $tahun, 'bulan' => $bulan])
            ->with('pesan', $pesan)
            ->with('peringatan', $tertahan->isEmpty() ? null
                : 'Belum diverifikasi karena di bawah target tanpa analisa/RTL: '
                    .$tertahan->map(fn (Capaian $c) => $c->indikator->kode)->implode(', ')
                    .'. Kembalikan ke PJ lewat tombol Periksa.');
    }

    private function tahunBulan(Request $request): array
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        return [(int) $data['tahun'], (int) $data['bulan']];
    }

    /** Pisahkan angka terkirim menjadi yang siap diverifikasi dan yang tertahan. */
    private function pisahkan(int $tahun, int $bulan): array
    {
        $terkirim = Capaian::query()
            ->with('indikator')
            ->where('bulan', $bulan)
            ->where('status', 'terkirim')
            ->whereHas('indikator', fn ($q) => $q->where('tahun', $tahun))
            ->get()
            ->sortBy(fn (Capaian $c) => $c->indikator->kode)
            ->values();

        return $terkirim->partition(fn (Capaian $c) => ! $c->analisaBelumLengkap($c->indikator))->all();
    }

    /** Kembali ke daftar menunggu verifikasi bulan yang sama. */
    private function kembaliKeDaftar(Capaian $capaian): RedirectResponse
    {
        return redirect()->route('capaian.index', [
            'tahun' => $capaian->indikator->tahun,
            'bulan' => $capaian->bulan,
            'status' => 'menunggu',
        ]);
    }
}
