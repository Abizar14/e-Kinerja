<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menambahkan header keamanan ke setiap tanggapan.
 *
 * Karena script-src dan style-src hanya mengizinkan 'self', aplikasi ini
 * TIDAK boleh memakai <style>, atribut style="", maupun <script> sebaris.
 * Semua CSS dan JS dibangun lewat Vite ke folder public/build.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->csp());
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        return $response;
    }

    private function csp(): string
    {
        $aturan = [
            "default-src 'self'",
            "img-src 'self' data:",
            "style-src 'self'",
            "script-src 'self'",
            "font-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        // Hanya untuk pengembangan dengan "npm run dev" (server Vite di port lain).
        // Di server produksi biarkan mati dan pakai hasil "npm run build".
        if (config('app.debug') && env('CSP_IZINKAN_VITE_DEV', false)) {
            $vite = (string) env('CSP_ASAL_VITE', 'http://localhost:5173 ws://localhost:5173');
            $aturan[0] .= ' '.$vite;
            $aturan[2] .= ' '.$vite;
            $aturan[3] .= ' '.$vite;
        }

        return implode('; ', $aturan);
    }
}
