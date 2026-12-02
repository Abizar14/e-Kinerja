<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasukRequest;
use App\Models\User;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Masuk dan keluar aplikasi.
 *
 * Pesan kesalahan dibuat sama untuk username yang tidak ada maupun
 * kata sandi yang salah, agar tidak bisa dipakai menebak daftar akun.
 */
class MasukController extends Controller
{
    private const PESAN_SALAH = 'Username atau kata sandi salah.';

    public function form(): View
    {
        return view('auth.masuk');
    }

    public function masuk(MasukRequest $request): RedirectResponse
    {
        $username = (string) $request->input('username');
        $sandi = (string) $request->input('password');

        $user = User::where('username', $username)->first();

        // 1. Akun yang sedang terkunci tidak diperiksa sandinya sama sekali,
        //    sehingga sandi yang benar pun tetap ditolak selama masa kunci.
        if ($user && $user->terkunci()) {
            Catat::tulis('login_ditolak_terkunci', 'users', $user->id, ['username' => $username]);

            throw ValidationException::withMessages([
                'username' => "Akun terkunci karena salah kata sandi 5 kali. Coba lagi dalam {$user->sisaMenitKunci()} menit.",
            ]);
        }

        // 2. Periksa kata sandi.
        if (! $user || ! Hash::check($sandi, $user->password)) {
            if ($user) {
                $this->catatKegagalan($user);
            } else {
                Catat::tulis('login_gagal', 'users', null, ['username' => $username, 'sebab' => 'username tidak ada']);
            }

            throw ValidationException::withMessages(['username' => self::PESAN_SALAH]);
        }

        // 3. Sandi benar, tetapi akun dinonaktifkan Admin.
        if (! $user->aktif) {
            Catat::tulis('login_ditolak_nonaktif', 'users', $user->id, ['username' => $username]);

            throw ValidationException::withMessages([
                'username' => 'Akun Anda sudah dinonaktifkan. Hubungi Admin.',
            ]);
        }

        // 4. Berhasil masuk.
        $user->forceFill([
            'gagal_login' => 0,
            'kunci_sampai' => null,
            'login_terakhir' => now(),
        ])->saveQuietly();

        Auth::login($user, $request->boolean('ingat'));
        $request->session()->regenerate();

        Catat::tulis('masuk', 'users', $user->id, ['username' => $user->username]);

        return redirect()->intended(route('beranda'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        $id = Auth::id();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Catat::tulis('keluar', 'users', $id);

        return redirect()->route('masuk')->with('pesan', 'Anda sudah keluar dari aplikasi.');
    }

    /** Tambah hitungan gagal; bila sudah mencapai batas, kunci akun. */
    private function catatKegagalan(User $user): void
    {
        $batas = (int) config('ekinerja.login.batas_gagal', 5);
        $menit = (int) config('ekinerja.login.menit_kunci', 15);

        $gagal = $user->gagal_login + 1;
        $terkunci = $gagal >= $batas;

        $user->forceFill([
            'gagal_login' => $terkunci ? 0 : $gagal,
            'kunci_sampai' => $terkunci ? now()->addMinutes($menit) : $user->kunci_sampai,
        ])->saveQuietly();

        if ($terkunci) {
            Catat::tulis('akun_terkunci', 'users', $user->id, [
                'username' => $user->username,
                'percobaan' => $batas,
                'menit' => $menit,
            ]);
        } else {
            Catat::tulis('login_gagal', 'users', $user->id, [
                'username' => $user->username,
                'percobaan_ke' => $gagal,
            ]);
        }
    }
}
