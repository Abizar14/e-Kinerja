<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatas rute berdasarkan peran, dipakai seperti ini:
 *   Route::get(...)->middleware('peran:admin,kapus');
 */
class PeranDibutuhkan
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = Auth::user();

        abort_unless($user && $user->punyaPeran(...$peran), 403, 'Peran Anda tidak berhak membuka halaman ini.');

        return $next($request);
    }
}
