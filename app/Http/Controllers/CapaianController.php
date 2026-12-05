<?php

namespace App\Http\Controllers;

use App\Models\BuktiCapaian;
use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use App\Policies\CapaianPolicy;
use App\Support\Angka;
use App\Support\Bulan;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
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

        // Admin dan Tim Mutu membuka halaman ini dalam mode "periksa": angka
        // PJ hanya dilihat. Mengisi atas nama PJ harus dipilih dengan sengaja.
        $mode = $pembantu && $request->query('mode') !== 'isi' ? 'periksa' : 'isi';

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
        $bulanBulanLalu = Capaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', '<', $bulan)
            ->get()
            ->groupBy('indikator_id');

        $sebelumnya = $bulanBulanLalu
            ->map(fn ($baris) => (float) $baris->sum(fn (Capaian $c) => (float) $c->pembilang));

        // Angka terakhir sebelum bulan ini, untuk indikator rasio bersifat
        // kumulatif (mis. imunisasi): angkanya tidak boleh turun.
        $terakhirLalu = $bulanBulanLalu
            ->map(fn ($baris) => $baris->filter(fn (Capaian $c) => $c->nilai !== null)->sortByDesc('bulan')->first());

        $bukti = BuktiCapaian::query()
            ->whereIn('indikator_id', $daftar->pluck('id'))
            ->where('bulan', $bulan)
            ->orderBy('id')
            ->get()
            ->groupBy('indikator_id');

        return view('capaian.index', [
            'daftar' => $daftar,
            'capaian' => $capaian,
            'bukti' => $bukti,
            'sebelumnya' => $sebelumnya,
            'terakhirLalu' => $terakhirLalu,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'label' => $request->query('label'),
            'saringStatus' => $saringStatus,
            'mode' => $mode,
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
            'capaian.*.ya_tidak' => ['nullable', 'in:ya,tidak'],
            'capaian.*.analisa' => ['nullable', 'string', 'max:2000'],
            'capaian.*.rtl' => ['nullable', 'string', 'max:2000'],
            'capaian.*.bukti' => ['nullable', 'array', 'max:5'],
            'capaian.*.bukti.*' => ['file', 'max:'.BuktiCapaian::maksKb(), 'mimes:'.implode(',', BuktiCapaian::JENIS)],
            'capaian.*.hapus_bukti' => ['nullable', 'array'],
            'capaian.*.hapus_bukti.*' => ['integer'],
        ], [
            'capaian.*.bukti.*.max' => 'Berkas bukti paling besar '.intdiv(BuktiCapaian::maksKb(), 1024).' MB.',
            'capaian.*.bukti.*.mimes' => 'Bukti harus berupa PDF, foto (JPG/PNG), Word, Excel, atau PowerPoint.',
            'capaian.*.bukti.*.uploaded' => 'Berkas bukti gagal diunggah, mungkin terlalu besar.',
            'capaian.*.bukti.max' => 'Paling banyak 5 berkas bukti sekali simpan untuk satu indikator.',
        ]);

        $bulan = (int) $data['bulan'];
        $user = Auth::user();

        $disimpan = 0;
        $dikosongkan = [];
        $turun = [];
        $salahAngka = [];
        $ditolak = [];
        $wajibAnalisa = [];
        $melebihi = [];
        $bukti = ['diunggah' => 0, 'dihapus' => 0, 'penuh' => []];

        DB::transaction(function () use ($data, $bulan, $user, &$disimpan, &$dikosongkan, &$turun, &$salahAngka, &$ditolak, &$wajibAnalisa, &$melebihi, &$bukti) {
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

                // Berkas bukti tidak bergantung pada angka: tetap disimpan
                // walau angkanya belum lengkap.
                $this->aturBukti($indikator, $bulan, $isi, $user->id, $bukti);

                $tetap = $indikator->tipe_input === 'rasio_bulanan' && ! $indikator->ya_tidak ? $indikator->penyebut_tetap : null;

                $pembilang = $this->bacaAngka($isi['pembilang'] ?? null, $salahAngka, $indikator->kode.' (pembilang)');
                // Penyebut tetap dari Tim Mutu: isian penyebut dari formulir diabaikan.
                $penyebut = $tetap !== null
                    ? ['terbaca' => false, 'nilai' => null]
                    : $this->bacaAngka($isi['penyebut'] ?? null, $salahAngka, $indikator->kode.' (penyebut)');
                $nilai = $this->bacaAngka($isi['nilai'] ?? null, $salahAngka, $indikator->kode.' (nilai)');

                if ($pembilang['terbaca']) {
                    $baris->pembilang = $pembilang['nilai'];
                }
                if ($penyebut['terbaca']) {
                    $baris->penyebut = $penyebut['nilai'];
                }
                if ($tetap !== null) {
                    // Penyebut ikut terisi bila pembilang diisi. Angka lama yang
                    // pembilangnya tidak berubah dibiarkan dengan penyebut lamanya.
                    if ($baris->pembilang === null) {
                        $baris->penyebut = null;
                    } elseif (! $baris->exists || $baris->isDirty('pembilang') || $baris->penyebut === null) {
                        $baris->penyebut = $tetap;
                    }
                }
                // Ya/Tidak: terlaksana = 1/1 (100%), tidak = 0/1 (0%).
                if ($indikator->ya_tidak && $indikator->tipe_input === 'rasio_bulanan') {
                    $jawaban = $isi['ya_tidak'] ?? '';
                    $baris->pembilang = $jawaban === 'ya' ? 1 : ($jawaban === 'tidak' ? 0 : null);
                    $baris->penyebut = $jawaban === '' ? null : 1;
                }

                if ($indikator->tipe_input === 'skor' && $nilai['terbaca']) {
                    // Hanya skor yang ada di skala indikator (0/4/7/10).
                    $sah = $nilai['nilai'] === null
                        || array_key_exists((int) $nilai['nilai'], $indikator->pilihanSkor())
                        && (float) (int) $nilai['nilai'] === (float) $nilai['nilai'];
                    if ($sah) {
                        $baris->nilai = $nilai['nilai'];
                    } else {
                        $salahAngka[] = $indikator->kode.' (skor harus salah satu dari '.implode('/', array_keys($indikator->pilihanSkor())).')';
                    }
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
                if ($baris->analisaBelumLengkap($indikator)) {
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

                if ($this->turunPadahalKumulatif($indikator, $baris)) {
                    $turun[] = $indikator->kode;
                }
            }
        });

        $peringatan = $this->rangkumPeringatan($salahAngka, $ditolak, $wajibAnalisa, $melebihi);

        if ($turun !== []) {
            $peringatan = trim(($peringatan ?? '').' Tersimpan, tetapi lebih kecil dari bulan sebelumnya padahal indikatornya '
                .'kumulatif: '.implode(', ', $turun).'. Pastikan angkanya dihitung sejak Januari.');
        }

        $bagian = [];
        if ($bukti['diunggah'] > 0 || $bukti['dihapus'] > 0) {
            $bagian[] = trim(($bukti['diunggah'] > 0 ? $bukti['diunggah'].' berkas bukti diunggah. ' : '')
                .($bukti['dihapus'] > 0 ? $bukti['dihapus'].' berkas bukti dihapus.' : ''));
        }
        if ($bukti['penuh'] !== []) {
            $peringatan = trim(($peringatan ?? '').' Bukti tidak diunggah karena sudah '.BuktiCapaian::MAKS_PER_BULAN
                .' berkas pada bulan ini: '.implode(', ', $bukti['penuh']).'. Hapus berkas lama dulu.');
        }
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

    /** Indikator rasio kumulatif yang nilainya lebih kecil dari bulan sebelumnya. */
    /** Hapus bukti yang dicentang, lalu simpan berkas bukti baru. */
    private function aturBukti(Indikator $indikator, int $bulan, array $isi, int $userId, array &$bukti): void
    {
        $hapus = array_map('intval', (array) ($isi['hapus_bukti'] ?? []));
        if ($hapus !== []) {
            BuktiCapaian::query()
                ->where('indikator_id', $indikator->id)
                ->where('bulan', $bulan)
                ->whereIn('id', $hapus)
                ->get()
                ->each(function (BuktiCapaian $b) use (&$bukti) {
                    $b->delete();
                    $bukti['dihapus']++;
                });
        }

        $berkas = array_filter((array) ($isi['bukti'] ?? []), fn ($f) => $f instanceof UploadedFile);
        if ($berkas === []) {
            return;
        }

        $ada = BuktiCapaian::query()->where('indikator_id', $indikator->id)->where('bulan', $bulan)->count();

        foreach ($berkas as $f) {
            if ($ada >= BuktiCapaian::MAKS_PER_BULAN) {
                $bukti['penuh'][] = $indikator->kode;

                break;
            }

            $jalur = $f->store('bukti/'.$indikator->tahun.'/'.$indikator->id, 'local');
            $b = BuktiCapaian::create([
                'indikator_id' => $indikator->id,
                'bulan' => $bulan,
                'nama_asli' => Str::limit(basename(str_replace('\\', '/', $f->getClientOriginalName())), 190, '') ?: 'bukti',
                'jalur' => $jalur,
                'ukuran' => (int) $f->getSize(),
                'mime' => $f->getMimeType(),
                'diunggah_oleh' => $userId,
            ]);
            Catat::tulis('unggah', 'bukti', $b->id, ['indikator' => $indikator->kode, 'bulan' => $bulan]);
            $ada++;
            $bukti['diunggah']++;
        }
    }

    private function turunPadahalKumulatif(Indikator $indikator, Capaian $baris): bool
    {
        if ($indikator->tipe_input !== 'rasio_bulanan' || $indikator->sifat !== 'kumulatif' || $baris->nilai === null) {
            return false;
        }

        $lalu = Capaian::query()
            ->where('indikator_id', $indikator->id)
            ->where('bulan', '<', $baris->bulan)
            ->whereNotNull('nilai')
            ->orderByDesc('bulan')
            ->first();

        return $lalu !== null && (float) $baris->nilai < (float) $lalu->nilai;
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
