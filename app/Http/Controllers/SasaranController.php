<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Setting;
use App\Support\Angka;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman sasaran: mengisi sasaran riil dan sasaran DKK untuk
 * indikator bertipe kumulatif_sasaran, beberapa baris sekaligus.
 */
class SasaranController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());

        $daftar = Indikator::query()
            ->with('kelompok')
            ->tahun($tahun)
            ->where('tipe_input', 'kumulatif_sasaran')
            ->where('aktif', true)
            ->urut()
            ->get();

        return view('sasaran.index', [
            'daftar' => $daftar,
            'tahun' => $tahun,
            'daftarTahun' => Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all(),
            'bisaUbah' => Gate::allows('ubah-sasaran'),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        Gate::authorize('ubah-sasaran');

        $data = $request->validate([
            'sasaran' => ['required', 'array'],
            'sasaran.*.riil' => ['nullable', 'string', 'max:30'],
            'sasaran.*.dkk' => ['nullable', 'string', 'max:30'],
        ]);

        $diubah = 0;
        $salah = [];

        DB::transaction(function () use ($data, &$diubah, &$salah) {
            foreach ($data['sasaran'] as $id => $isi) {
                $indikator = Indikator::find((int) $id);

                if (! $indikator || $indikator->tipe_input !== 'kumulatif_sasaran') {
                    continue;
                }

                // Tulisan yang tidak terbaca sebagai angka dilewati, bukan dikosongkan,
                // agar isi lama tidak hilang karena salah tulis.
                $riil = $this->bacaAngka($isi['riil'] ?? null, $salah, $indikator->kode.' (riil)');
                $dkk = $this->bacaAngka($isi['dkk'] ?? null, $salah, $indikator->kode.' (DKK)');

                if ($riil['terbaca']) {
                    $indikator->sasaran_riil = $riil['nilai'];
                }

                if ($dkk['terbaca']) {
                    $indikator->sasaran_dkk = $dkk['nilai'];
                }

                if ($indikator->isDirty()) {
                    $indikator->save();
                    $diubah++;
                }
            }
        });

        return back()
            ->with('pesan', $diubah.' baris sasaran berhasil disimpan.')
            ->with('peringatan', $salah === [] ? null : 'Tidak terbaca sebagai angka: '.implode(', ', $salah));
    }

    /**
     * Baca angka gaya Indonesia.
     * Kembalikan ['terbaca' => bool, 'nilai' => float|null]; bila tulisannya
     * tidak terbaca, penandanya dicatat agar bisa dilaporkan ke pengguna.
     */
    private function bacaAngka(?string $teks, array &$salah, string $penanda): array
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return ['terbaca' => true, 'nilai' => null];
        }

        $angka = Angka::parse($teks);

        if ($angka === null) {
            $salah[] = $penanda;

            return ['terbaca' => false, 'nilai' => null];
        }

        return ['terbaca' => true, 'nilai' => $angka];
    }
}
