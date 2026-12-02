<?php

namespace App\Http\Controllers;

use App\Http\Requests\AliasRequest;
use App\Http\Requests\PegawaiRequest;
use App\Models\Kelompok;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use App\Models\Setting;
use App\Models\User;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Data master pegawai beserta alias namanya. */
class PegawaiController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('lihat-data');

        $daftar = Pegawai::query()
            ->with(['kelompok', 'user'])
            ->cari($request->query('cari'))
            ->when($request->query('profesi'), fn ($q, $v) => $q->where('profesi', $v))
            ->when($request->query('kelompok'), fn ($q, $v) => $q->where('kelompok_id', $v))
            ->when($request->query('akun') === 'punya', fn ($q) => $q->whereHas('user'))
            ->when($request->query('akun') === 'belum', fn ($q) => $q->whereDoesntHave('user'))
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($request->query('status') === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->orderBy('nama')
            ->paginate((int) config('ekinerja.per_halaman.pegawai', 30))
            ->withQueryString();

        return view('pegawai.index', [
            'daftar' => $daftar,
            'kelompok' => Kelompok::query()->urut()->get(),
            'profesi' => Pegawai::query()->whereNotNull('profesi')->distinct()->orderBy('profesi')->pluck('profesi'),
            'jumlahTanpaAkun' => Pegawai::query()->aktif()->whereDoesntHave('user')->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('kelola-pegawai');

        return view('pegawai.form', [
            'pegawai' => new Pegawai(['aktif' => true]),
            'kelompok' => Kelompok::query()->urut()->get(),
            'bisaUbah' => true,
        ]);
    }

    public function store(PegawaiRequest $request): RedirectResponse
    {
        $pegawai = Pegawai::create($request->validated());

        return redirect()->route('pegawai.show', $pegawai)
            ->with('pesan', 'Pegawai '.$pegawai->nama.' berhasil ditambahkan.');
    }

    /** Halaman detail sekaligus form ubah. Peran tanpa hak ubah melihat form terkunci. */
    public function show(Pegawai $pegawai): View
    {
        Gate::authorize('lihat-data');

        $tahun = Setting::tahunAktif();

        return view('pegawai.form', [
            'pegawai' => $pegawai->load(['alias', 'user', 'kelompok']),
            'kelompok' => Kelompok::query()->urut()->get(),
            'bisaUbah' => Gate::allows('kelola-pegawai'),
            'indikatorDipegang' => $pegawai->indikator()->where('tahun', $tahun)->urut()->get(),
            'lokasiBinaan' => $pegawai->lokasi()->orderBy('nama')->get(),
            'tahun' => $tahun,
        ]);
    }

    public function update(PegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $pegawai->update($request->validated());

        $catatan = null;

        // Pegawai yang dinonaktifkan membuat akunnya ikut nonaktif.
        if (! $pegawai->aktif && $pegawai->user && $pegawai->user->aktif) {
            $catatan = $this->nonaktifkanAkun($pegawai);
        }

        return redirect()->route('pegawai.show', $pegawai)
            ->with('pesan', 'Data pegawai '.$pegawai->nama.' berhasil disimpan.')
            ->with('peringatan', $catatan);
    }

    public function tambahAlias(AliasRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $pegawai->alias()->create(['alias' => $request->input('alias')]);

        return redirect()->route('pegawai.show', $pegawai)
            ->with('pesan', 'Alias berhasil ditambahkan.');
    }

    public function hapusAlias(Pegawai $pegawai, PegawaiAlias $alias): RedirectResponse
    {
        Gate::authorize('kelola-pegawai');
        abort_unless($alias->pegawai_id === $pegawai->id, 404);

        $alias->delete();

        return redirect()->route('pegawai.show', $pegawai)
            ->with('pesan', 'Alias berhasil dihapus.');
    }

    /**
     * Akun ikut nonaktif bersama pegawainya.
     * Kembalikan pesan peringatan bila akun tidak dapat dinonaktifkan.
     */
    private function nonaktifkanAkun(Pegawai $pegawai): ?string
    {
        $akun = $pegawai->user;

        if ($akun->adalahAdmin() && User::jumlahAdminAktif() <= 1) {
            return 'Akun '.$akun->username.' tetap aktif karena merupakan satu-satunya Admin aktif. '
                .'Tambahkan Admin lain terlebih dahulu.';
        }

        DB::transaction(function () use ($akun) {
            $akun->update(['aktif' => false]);
            Catat::tulis('akun_nonaktif_ikut_pegawai', 'users', $akun->id, ['username' => $akun->username]);
        });

        return null;
    }
}
