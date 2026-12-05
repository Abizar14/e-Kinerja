<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Minilokakarya;
use App\Models\Pegawai;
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
            'templatAgenda' => Minilokakarya::templatAgenda($bulan),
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
            'jam_mulai' => ['nullable', 'string', 'max:20'],
            'jam_selesai' => ['nullable', 'string', 'max:20'],
            'tempat' => ['nullable', 'string', 'max:150'],
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'tanggal_surat' => ['nullable', 'date'],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'notulen' => ['nullable', 'string', 'max:20000'],
            'program_baru' => ['nullable', 'string', 'max:5000'],
            'kesepakatan' => ['nullable', 'string', 'max:10000'],
        ], [], [
            'tanggal_rapat' => 'tanggal rapat',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'nomor_surat' => 'nomor surat',
            'tanggal_surat' => 'tanggal surat',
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

    /**
     * Draf nota dinas undangan lokmin beserta lampiran agenda, siap dicetak.
     * Surat resmi tetap dinomori dan ditandatangani elektronik di aplikasi
     * persuratan; halaman ini hanya menyiapkan isinya.
     */
    public function undangan(Request $request): View
    {
        Gate::authorize('kelola-minilokakarya');

        [$tahun, $bulan, $catatan] = $this->catatanDiminta($request);
        [$bulanRapat, $tahunRapat] = $catatan->bulanRapat();

        return view('minilokakarya.undangan', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'catatan' => $catatan,
            'agenda' => $catatan->barisAgenda(),
            'namaBulanRapat' => Bulan::nama($bulanRapat),
            'tahunRapat' => $tahunRapat,
            'kop' => $this->kop(),
            'tanggalSurat' => $catatan->tanggal_surat ?? now()->setTimezone(config('ekinerja.zona_waktu', 'Asia/Jakarta')),
        ]);
    }

    /** Daftar hadir lokmin: semua pegawai aktif, siap dicetak dan ditandatangani. */
    public function daftarHadir(Request $request): View
    {
        Gate::authorize('kelola-minilokakarya');

        [$tahun, $bulan, $catatan] = $this->catatanDiminta($request);
        [$bulanRapat, $tahunRapat] = $catatan->bulanRapat();

        $pegawai = Pegawai::query()
            ->where('aktif', true)
            ->with('kelompok')
            ->get()
            ->sortBy([
                fn ($a, $b) => ($a->kelompok?->urutan ?? 999) <=> ($b->kelompok?->urutan ?? 999),
                fn ($a, $b) => strcasecmp($a->nama, $b->nama),
            ])
            ->values();

        return view('minilokakarya.daftar-hadir', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'catatan' => $catatan,
            'pegawai' => $pegawai,
            'namaBulanRapat' => Bulan::nama($bulanRapat),
            'tahunRapat' => $tahunRapat,
            'kop' => $this->kop(),
        ]);
    }

    /** @return array{0: int, 1: int, 2: Minilokakarya} */
    private function catatanDiminta(Request $request): array
    {
        $tahun = (int) ($request->query('tahun') ?: Setting::tahunAktif());
        $bulan = Bulan::sah($request->query('bulan')) ? (int) $request->query('bulan') : CapaianPolicy::bulanLapor($tahun);
        $catatan = Minilokakarya::query()->firstOrNew(['tahun' => $tahun, 'bulan' => $bulan]);

        return [$tahun, $bulan, $catatan];
    }

    /** Isi kop surat dan penandatangan dari Pengaturan. */
    private function kop(): array
    {
        $baris = fn (string $kunci) => array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) Setting::ambil($kunci, '')))));

        // Baris judul kop. Nama puskesmas ditambahkan di bawahnya bila belum
        // tertulis (mis. kop hanya berisi pemerintah kota dan dinas).
        $puskesmas = Setting::namaPuskesmas();
        $judul = $baris('kop_instansi');
        $sudahAda = collect($judul)->contains(fn ($b) => mb_stripos($b, $puskesmas) !== false);
        if (! $sudahAda) {
            $judul[] = $puskesmas;
        }

        return [
            'judul' => $judul,
            'instansi' => $baris('kop_instansi'),
            'logo' => (string) Setting::ambil('kop_logo', '') !== '',
            'puskesmas' => $puskesmas,
            'alamat' => $baris('kop_alamat'),
            'kepala_nama' => trim((string) Setting::ambil('kepala_nama', '')),
            'kepala_pangkat' => trim((string) Setting::ambil('kepala_pangkat', '')),
            'kepala_nip' => trim((string) Setting::ambil('kepala_nip', '')),
        ];
    }
}
