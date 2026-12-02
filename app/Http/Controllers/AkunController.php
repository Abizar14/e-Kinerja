<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Http\Requests\AkunRequest;
use App\Http\Requests\PeranRequest;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\User;
use App\Support\Catat;
use App\Support\NamaPengguna;
use App\Support\SandiSementara;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pembuatan akun, pengaturan peran, dan reset kata sandi.
 * Kata sandi sementara hanya ditampilkan satu kali lewat flash session.
 */
class AkunController extends Controller
{
    /** Buat akun untuk satu pegawai. */
    public function store(AkunRequest $request, Pegawai $pegawai): RedirectResponse
    {
        abort_if($pegawai->user !== null, 409, 'Pegawai ini sudah punya akun.');

        $sandi = SandiSementara::buat();

        $akun = DB::transaction(function () use ($request, $pegawai, $sandi) {
            $akun = User::create([
                'pegawai_id' => $pegawai->id,
                'username' => $request->input('username'),
                'password' => $sandi,
                'harus_ganti_sandi' => true,
                'aktif' => true,
            ]);

            $peran = $request->input('peran', []);
            $akun->aturPeran($peran === [] ? [Peran::Petugas->value] : $peran);

            return $akun;
        });

        Catat::tulis('buat_akun', 'users', $akun->id, [
            'username' => $akun->username,
            'pegawai' => $pegawai->nama,
            'peran' => implode(', ', $akun->peran()),
        ]);

        return redirect()->route('pegawai.show', $pegawai)
            ->with('pesan', 'Akun berhasil dibuat.')
            ->with('sandi_sekali', [[
                'nama' => $pegawai->nama,
                'username' => $akun->username,
                'sandi' => $sandi,
            ]]);
    }

    /** Ubah peran dan status aktif sebuah akun. */
    public function perbarui(PeranRequest $request, User $akun): RedirectResponse
    {
        $saya = $request->user();
        $peran = $request->input('peran', []);
        $aktif = $request->boolean('aktif');

        // Admin tidak boleh mencabut peran admin dirinya sendiri atau menonaktifkan dirinya.
        if ($saya->id === $akun->id) {
            if ($saya->adalahAdmin() && ! in_array(Peran::Admin->value, $peran, true)) {
                return back()->withErrors(['peran' => 'Anda tidak dapat mencabut peran Admin milik sendiri.']);
            }

            if (! $aktif) {
                return back()->withErrors(['aktif' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            }
        }

        // Harus selalu ada minimal satu Admin yang aktif.
        $tadinyaAdmin = $akun->adalahAdmin();
        $masihAdmin = in_array(Peran::Admin->value, $peran, true) && $aktif;

        if ($tadinyaAdmin && ! $masihAdmin && User::jumlahAdminAktif() <= 1) {
            return back()->withErrors([
                'peran' => 'Harus ada minimal satu Admin yang aktif. Tambahkan Admin lain terlebih dahulu.',
            ]);
        }

        $peranLama = $akun->peran();

        DB::transaction(function () use ($akun, $peran, $aktif) {
            $akun->update(['aktif' => $aktif]);
            $akun->aturPeran($peran);
        });

        Catat::tulis('ubah_peran', 'users', $akun->id, [
            'username' => $akun->username,
            'peran' => ['lama' => implode(', ', $peranLama), 'baru' => implode(', ', $akun->peran())],
        ]);

        return back()->with('pesan', 'Akun '.$akun->username.' berhasil diperbarui.');
    }

    /** Reset kata sandi menjadi sandi sementara baru. */
    public function resetSandi(User $akun): RedirectResponse
    {
        Gate::authorize('kelola-akun');

        $sandi = SandiSementara::buat();

        $akun->forceFill([
            'password' => $sandi,
            'harus_ganti_sandi' => true,
            'gagal_login' => 0,
            'kunci_sampai' => null,
        ])->saveQuietly();

        Catat::tulis('reset_sandi', 'users', $akun->id, ['username' => $akun->username]);

        return back()
            ->with('pesan', 'Kata sandi berhasil direset.')
            ->with('sandi_sekali', [[
                'nama' => $akun->namaTampil(),
                'username' => $akun->username,
                'sandi' => $sandi,
            ]]);
    }

    /** Halaman pratinjau pembuatan akun massal. */
    public function massalForm(): View
    {
        Gate::authorize('kelola-akun');

        return view('pegawai.akun-massal', ['calon' => $this->calonAkun()]);
    }

    /** Buat akun untuk semua pegawai aktif yang belum punya akun. */
    public function massalBuat(): RedirectResponse
    {
        Gate::authorize('kelola-akun');

        $calon = $this->calonAkun();

        if ($calon === []) {
            return redirect()->route('pegawai.index')
                ->with('peringatan', 'Semua pegawai aktif sudah punya akun.');
        }

        $hasil = [];

        DB::transaction(function () use ($calon, &$hasil) {
            foreach ($calon as $baris) {
                $sandi = SandiSementara::buat();

                $akun = User::create([
                    'pegawai_id' => $baris['pegawai']->id,
                    'username' => $baris['username'],
                    'password' => $sandi,
                    'harus_ganti_sandi' => true,
                    'aktif' => true,
                ]);

                $akun->aturPeran($baris['peran']);

                $hasil[] = [
                    'nama' => $baris['pegawai']->nama,
                    'username' => $akun->username,
                    'sandi' => $sandi,
                    'peran' => $baris['peran'],
                ];
            }
        });

        Catat::tulis('buat_akun_massal', 'users', null, ['jumlah' => count($hasil)]);

        // Dipakai kunci tersendiri supaya tabel tidak tampil dua kali,
        // karena layout sudah menampilkan kunci "sandi_sekali".
        return redirect()->route('pegawai.akun-massal.hasil')
            ->with('pesan', count($hasil).' akun berhasil dibuat.')
            ->with('sandi_massal', $hasil);
    }

    /** Halaman hasil: tabel nama, username, dan sandi yang hanya tampil sekali. */
    public function massalHasil(): View
    {
        Gate::authorize('kelola-akun');

        return view('pegawai.akun-massal-hasil', ['hasil' => session('sandi_massal', [])]);
    }

    /**
     * Pegawai aktif yang belum punya akun, beserta username dan peran awalnya.
     *   - semua mendapat peran petugas
     *   - PJ indikator tahun aktif mendapat pj_program
     *   - jabatan Kepala Puskesmas mendapat kapus
     */
    private function calonAkun(): array
    {
        $tahun = Setting::tahunAktif();

        $idPj = DB::table('indikator_pj')
            ->join('indikator', 'indikator.id', '=', 'indikator_pj.indikator_id')
            ->where('indikator.tahun', $tahun)
            ->pluck('indikator_pj.pegawai_id')
            ->unique()
            ->all();

        $pegawai = Pegawai::query()->aktif()->whereDoesntHave('user')->orderBy('nama')->get();

        $dipakai = [];
        $calon = [];

        foreach ($pegawai as $satu) {
            $username = NamaPengguna::unik($satu->nama, $dipakai);
            $dipakai[] = $username;

            $peran = [Peran::Petugas->value];

            if (in_array($satu->id, $idPj)) {
                $peran[] = Peran::PjProgram->value;
            }

            if ($satu->jabatan && str_contains(mb_strtolower($satu->jabatan), 'kepala puskesmas')) {
                $peran[] = Peran::Kapus->value;
            }

            $calon[] = [
                'pegawai' => $satu,
                'username' => $username,
                'peran' => array_values(array_unique($peran)),
            ];
        }

        return $calon;
    }
}
