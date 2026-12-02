<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Selama kolom harus_ganti_sandi masih true, pengguna hanya boleh membuka
 * halaman ganti sandi dan tombol keluar.
 */
class HarusGantiSandi
{
    /** Rute yang tetap boleh dibuka walaupun sandi belum diganti. */
    private const BOLEH = ['sandi.form', 'sandi.simpan', 'keluar'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->harus_ganti_sandi && ! in_array($request->route()?->getName(), self::BOLEH, true)) {
            return redirect()->route('sandi.form')
                ->with('peringatan', 'Silakan ganti kata sandi Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
