<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\GantiSandiRequest;
use App\Support\Catat;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Halaman ganti kata sandi, juga dipakai saat login pertama. */
class GantiSandiController extends Controller
{
    public function form(): View
    {
        return view('auth.ganti-sandi', [
            'wajib' => (bool) auth()->user()->harus_ganti_sandi,
        ]);
    }

    public function simpan(GantiSandiRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->string('sandi_baru')->value(),
            'harus_ganti_sandi' => false,
        ])->saveQuietly();

        // Tulis sendiri ke log agar isi kata sandi tidak pernah tercatat.
        Catat::tulis('ganti_sandi', 'users', $user->id, ['username' => $user->username]);

        $request->session()->regenerate();

        return redirect()->route('beranda')->with('pesan', 'Kata sandi berhasil diganti.');
    }
}
