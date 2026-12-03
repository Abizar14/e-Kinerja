<?php

use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\HarusGantiSandi;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PeranDibutuhkan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Header keamanan dipasang pada semua permintaan web.
        $middleware->web(append: [
            HeaderKeamanan::class,
            AkunAktif::class,
            HarusGantiSandi::class,
        ]);

        $middleware->alias([
            'peran' => PeranDibutuhkan::class,
        ]);

        // Tamu yang membuka halaman terlindungi diarahkan ke halaman masuk.
        $middleware->redirectGuestsTo(fn () => route('masuk'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF kedaluwarsa (419), biasanya karena sesi habis setelah
        // 30 menit tidak aktif lalu pengguna menekan Simpan. Daripada
        // menampilkan halaman galat, arahkan ke tempat yang masuk akal.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            if (! $request->user()) {
                return redirect()->route('masuk')->with('info',
                    'Sesi Anda berakhir karena terlalu lama tidak aktif. Silakan masuk lagi. '
                    .'Isian yang belum tersimpan perlu diketik ulang.');
            }

            return back()
                ->withInput($request->except(['password', 'sandi_lama', 'sandi_baru', 'sandi_baru_confirmation', '_token']))
                ->with('peringatan', 'Halaman sudah terlalu lama dibuka, jadi isian belum tersimpan. Periksa lagi isiannya lalu tekan Simpan sekali lagi.');
        });
    })->create();
