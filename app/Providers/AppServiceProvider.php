<?php

namespace App\Providers;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Lokasi;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use App\Models\Setting;
use App\Models\User;
use App\Observers\ObserverLog;
use App\Policies\CapaianPolicy;
use App\Policies\IndikatorPolicy;
use App\Support\HakAkses;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Model yang setiap perubahannya dicatat ke log aktivitas. */
    private const DICATAT = [
        Pegawai::class,
        PegawaiAlias::class,
        User::class,
        Indikator::class,
        Lokasi::class,
        Kelompok::class,
        Setting::class,
        NamaBelumCocok::class,
        Capaian::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->daftarkanIzin();
        $this->daftarkanPencatatan();

        Gate::policy(Indikator::class, IndikatorPolicy::class);
        Gate::policy(Capaian::class, CapaianPolicy::class);

        // Pemeriksaan per indikator untuk capaian bulanan: selain peran, juga
        // memeriksa apakah pengguna PJ indikator itu dan masih dalam batas waktu.
        Gate::define('isi-capaian-indikator', function (User $user, Indikator $indikator, int $bulan) {
            return (new CapaianPolicy)->isi($user, $indikator, $bulan);
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }

    /** Satu Gate untuk setiap izin pada App\Support\HakAkses. */
    private function daftarkanIzin(): void
    {
        foreach (HakAkses::daftar() as $izin) {
            Gate::define($izin, function (User $user) use ($izin) {
                return $user->punyaPeran(...HakAkses::peranUntuk($izin));
            });
        }
    }

    private function daftarkanPencatatan(): void
    {
        foreach (self::DICATAT as $model) {
            $model::observe(ObserverLog::class);
        }
    }
}
