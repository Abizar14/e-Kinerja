<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Mengisi pengaturan awal bila belum ada. */
class PengaturanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Setting::BAWAAN as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        Setting::lupakanIngatan();
    }
}
