<?php

use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\HarusGantiSandi;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PeranDibutuhkan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        //
    })->create();
