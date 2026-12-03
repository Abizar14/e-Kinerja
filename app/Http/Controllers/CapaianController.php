<?php

namespace App\Http\Controllers;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use App\Policies\CapaianPolicy;
use App\Support\Angka;
use App\Support\Bulan;
use App\Support\Rekap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Halaman input capaian bulanan (Fase 1).
 *
 * PJ program hanya melihat indikator yang menjadi tanggung jawabnya.
 * Admin dan Tim Mutu melihat semuanya dan boleh membantu mengisi.
 */
class CapaianController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $user = Auth::user();
        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());
        $bulan = Bulan::sah($request->query('bulan'))
            ? (int) $request->query('bulan')
            : CapaianPolicy::bulanLapor($tahun);

        $pembantu = $user->punyaPeran('admin', 'tim_mutu');

        // Kepala Puskesmas dan Dinkes melihat semua indikator, tanpa mengisi.
        $lihatSemua = $pembantu || $user->punyaPeran('kapus', 'dinkes');

        $pertanyaan = Indikator::query()
            ->with(['kelompok', 'pj'])
            ->tahun($tahun)
            ->where('aktif', true)
            ->where('status', 'ditetapkan');

        // PJ hanya melihat indikatornya sendiri. Pengguna tanpa data pegawai
        // (misalnya akun admin pertama) tidak punya indikator apa pun.
        if (! $lihatSemua) {
            $pertanyaan->whereHas('pj', fn ($q) => $q->where('pegawai.id', $user->pegawai_id ?? 0));
        }

        if ($request->filled('label')) {
            $pertanyaan->label($request->query('label'));
        }

        $daftar = $pertanyaan->urut()->get();

        // Ambil angka bulan ini sekaligus, supaya tidak satu query per baris.
        $capaian = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', $bulan)
            ->get()
            ->keyBy('indikator_id');

        // Saring menurut status, mis. Tim Mutu hanya ingin melihat yang
        // menunggu verifikasi.
        $saringStatus = in_array($request->query('status'), ['belum', 'menunggu', 'terverifikasi'], true)
            ? $request->query('status')
            : null;

        if ($saringStatus !== null) {
            $daftar = $daftar->filter(function (Indikator $indikator) use ($capaian, $saringStatus) {
                $baris = $capaian->get($indikator->id);

                return match ($saringStatus) {
                    'belum' => $baris === null,
                    'menunggu' => $baris?->status === 'terkirim',
                    'terverifikasi' => $baris?->status === 'terverifikasi',
                };
            })->values();
        }

        // Jumlah layanan sampai bulan sebelumnya, untuk indikator kumulatif.
        $sebelumnya = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', '<', $bulan)
            ->get()
            ->groupBy('indikator_id')
            ->map(fn ($baris) => (float) $baris->sum(fn (Capaian $c) => (float) $c->pembilang));

        return view('capaian.index', [
            'daftar' => $daftar,
            'capaian' => $capaian,
            'sebelumnya' => $sebelumnya,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'label' => $request->query('label'),
            'saringStatus' => $saringStatus,
            'jumlahMenunggu' => $capaian->where('status', 'terkirim')->count(),
            'daftarTahun' => Indikator::query()->distinct()->orderBy('tahun')->pluck('tahun')->all(),
            'bisaIsi' => Gate::allows('isi-capaian'),
            'bisaVerifikasi' => Gate::allows('verifikasi-capaian'),
            'masihDalamBatas' => CapaianPolicy::masihDalamBatas($tahun, $bulan),
            'belumBerjalan' => CapaianPolicy::belumBerjalan($tahun, $bulan),
            'bulanBerjalan' => CapaianPolicy::bulanBerjalan($tahun, $bulan),
            'keteranganBatas' => CapaianPolicy::keteranganBatas($tahun, $bulan),
            'pembantu' => $pembantu,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        Gate::authorize('isi-capaian');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'capaian' => ['required', 'array'],
            'capaian.*.pembilang' => ['nullable', 'string', 'max:30'],
            'capaian.*.penyebut' => ['nullable', 'string', 'max:30'],
            'capaian.*.nilai' => ['nullable', 'string', 'max:30'],
            'capaian.*.analisa' => ['nullable', 'string', 'max:2000'],
            'capaian.*.rtl' => ['nullable', 'string', 'max:2000'],
        ]);

        $bulan = (int) $data['bulan'];
        $user = Auth::user();

        $disimpan = 0;
        $dikosongkan = [];
        $salahAngka = [];
        $ditolak = [];
        $wajibAnalisa = [];
        $melebihi = [];

        DB::transaction(function () use ($data, $bulan, $user, &$disimpan, &$dikosongkan, &$salahAngka, &$ditolak, &$wajibAnalisa, &$melebihi) {
            foreach ($data['capaian'] as $id => $isi) {
                $indikator = Indikator::find((int) $id);

                if (! $indikator || (int) $indikator->tahun !== (int) $data['tahun']) {
                    continue;
                }

                // Lapis kedua dan ketiga: orangnya dan batas waktunya.
                $izin = Gate::inspect('isi-capaian-indikator', [$indikator, $bulan]);

                if (! $izin->allowed()) {
                    $ditolak[] = $indikator->kode;

                    continue;
                }

                $baris = Capaian::firstOrNew([
                    'indikator_id' => $indikator->id,
                    'bulan' => $bulan,
                ]);

                // Angka terverifikasi hanya bisa diubah setelah kuncinya dibuka
                // dengan alasan (PRD R8), juga oleh Admin dan Tim Mutu.
                if ($baris->exists && ! $baris->bolehDiubahPj()) {
                    $ditolak[] = $indikator->kode.' (terkunci, buka kunci dulu)';

                    continue;
                }

                $pembilang = $this->bacaAngka($isi['pembilang'] ?? null, $salahAngka, $indikator->kode.' (pembilang)');
                $penyebut = $this->bacaAngka($isi['penyebut'] ?? null, $salahAngka, $indikator->kode.' (penyebut)');
                $nilai = $this->bacaAngka($isi['nilai'] ?? null, $salahAngka, $indikator->kode.' (nilai)');

                if ($pembilang['terbaca']) {
                    $baris->pembilang = $pembilang['nilai'];
                }
                if ($penyebut['terbaca']) {
                    $baris->penyebut = $penyebut['nilai'];
                }
                if ($indikator->tipe_input === 'skor' && $nilai['terbaca']) {
                    $baris->nilai = $nilai['nilai'];
                }

                $baris->analisa = trim((string) ($isi['analisa'] ?? '')) ?: null;
                $baris->rtl = trim((string) ($isi['rtl'] ?? '')) ?: null;

                // PRD F1.1: pembilang tidak boleh melebihi penyebut, kecuali
                // indikator yang ditandai boleh di atas 100%.
                if ($indikator->tipe_input === 'rasio_bulanan'
                    && ! $indikator->boleh_lebih_100
                    && $baris->pembilang !== null && $baris->penyebut !== null
                    && (float) $baris->pembilang > (float) $baris->penyebut) {
                    $melebihi[] = $indikator->kode;

                    continue;
                }

                $baris->hitungNilai($indikator);

                // Semua kolom dikosongkan: angka yang terlanjur salah dihapus.
                // Baris yang memang belum pernah diisi cukup dilewati.
                if (! $baris->terisi() && $baris->analisa === null && $baris->rtl === null) {
                    if ($baris->exists) {
                        $baris->delete();
                        $dikosongkan[] = $indikator->kode;
                    }

                    continue;
                }

                // Analisa dan rencana tindak lanjut wajib bila di bawah target.
                if ($this->perluAnalisa($indikator, $baris) && ($baris->analisa === null || $baris->rtl === null)) {
                    $wajibAnalisa[] = $indikator->kode;

                    continue;
                }

                // Baris yang angkanya tidak berubah dibiarkan, supaya status
                // verifikasinya tidak hilang dan hitungan "tersimpan" jujur.
                if (! $baris->isDirty()) {
                    continue;
                }

                $baris->status = 'terkirim';
                $baris->diisi_oleh = $user->id;
                $baris->diisi_pada = now();
                $baris->save();
                $disimpan++;
            }
        });

        $peringatan = $this->rangkumPeringatan($salahAngka, $ditolak, $wajibAnalisa, $melebihi);

        $bagian = [];
        if ($disimpan > 0) {
            $bagian[] = $disimpan.' indikator bulan '.Bulan::nama($bulan).' berhasil disimpan.';
        }
        if ($dikosongkan !== []) {
            $bagian[] = 'Angka bulan '.Bulan::nama($bulan).' dihapus karena kolomnya dikosongkan: '.implode(', ', $dikosongkan).'.';
        }

        $pesan = match (true) {
            $bagian !== [] => implode(' ', $bagian),
            $peringatan === null => 'Tidak ada angka yang berubah.',
            default => null,
        };

        return back()
            ->with('pesan', $pesan)
            ->with('peringatan', $peringatan);
    }

    /**
     * Apakah baris ini wajib diisi analisa dan rencana tindak lanjut.
     *
     * Wajib bila angkanya ada dan belum memenuhi target. Untuk indikator
     * kumulatif, angka satu bulan belum bisa dibandingkan dengan target
     * tahunan, sehingga analisa tidak dipaksakan di halaman input bulanan.
     */
    private function perluAnalisa(Indikator $indikator, Capaian $baris): bool
    {
        if ($indikator->tipe_input === 'kumulatif_sasaran') {
            return false;
        }

        $tercapai = Rekap::tercapai($indikator, $baris->nilai === null ? null : (float) $baris->nilai);

        return $tercapai === false;
    }

    /** Gabungkan semua hal yang perlu diberitahukan ke pengguna. */
    private function rangkumPeringatan(array $salahAngka, array $ditolak, array $wajibAnalisa, array $melebihi = []): ?string
    {
        $bagian = [];

        if ($melebihi !== []) {
            $bagian[] = 'Belum tersimpan karena pembilang lebih besar dari penyebut: '.implode(', ', $melebihi)
                .'. Periksa lagi angkanya, atau minta Admin menandai indikator ini "boleh di atas 100%".';
        }

        if ($salahAngka !== []) {
            $bagian[] = 'Tidak terbaca sebagai angka: '.implode(', ', $salahAngka).'.';
        }
        if ($ditolak !== []) {
            $bagian[] = 'Tidak boleh Anda isi atau sudah terkunci: '.implode(', ', array_unique($ditolak)).'.';
        }
        if ($wajibAnalisa !== []) {
            $bagian[] = 'Belum tersimpan karena capaian di bawah target sedangkan analisa dan '
                .'rencana tindak lanjut belum lengkap: '.implode(', ', $wajibAnalisa).'.';
        }

        return $bagian === [] ? null : implode(' ', $bagian);
    }

    /**
     * Baca angka gaya Indonesia. Tulisan yang tidak terbaca dilewati, bukan
     * dikosongkan, supaya isi lama tidak hilang karena salah tulis.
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
