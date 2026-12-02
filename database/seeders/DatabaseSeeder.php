<?php

namespace Database\Seeders;

use App\Support\Catat;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeding tidak perlu masuk log aktivitas.
        Catat::tanpaLog(function () {
            $this->call([
                PengaturanSeeder::class,
                KelompokSeeder::class,
                DataAwalSeeder::class,
            ]);
        });
    }
}
