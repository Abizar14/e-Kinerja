<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\User;
use App\Support\Catat;
use App\Support\SandiSementara;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Pemasangan awal aplikasi: membuat tabel, mengisi data master,
 * dan membuat akun Admin pertama.
 *
 * Perintah ini menolak jalan bila tabel users sudah berisi akun,
 * supaya data yang sudah dipakai tidak tertimpa.
 */
class Install extends Command
{
    protected $signature = 'ekinerja:install
                            {--tanpa-migrasi : Jangan menjalankan migrasi basis data}
                            {--tanpa-seed : Jangan mengisi data master awal}';

    protected $description = 'Pasang aplikasi e-Kinerja dan buat akun Admin pertama';

    public function handle(): int
    {
        $this->info('Pemasangan e-Kinerja Puskesmas');
        $this->line('');

        if (Schema::hasTable('users') && User::query()->exists()) {
            $this->error('Tabel users sudah berisi '.User::query()->count().' akun.');
            $this->line('Perintah ini hanya untuk pemasangan pertama dan tidak dijalankan.');
            $this->line('Bila lupa kata sandi Admin, gunakan tombol reset sandi dari Admin lain,');
            $this->line('atau hubungi pengelola server untuk membuat akun baru lewat tinker.');

            return self::FAILURE;
        }

        if (! $this->option('tanpa-migrasi')) {
            $this->line('1. Menyiapkan tabel basis data...');
            $this->call('migrate', ['--force' => true]);
        }

        if (! $this->option('tanpa-seed')) {
            $this->line('2. Mengisi data master awal...');
            $this->call('db:seed', ['--force' => true]);
        }

        $this->line('3. Membuat akun Admin pertama...');

        $sandi = SandiSementara::panjang(12);

        $admin = Catat::tanpaLog(function () use ($sandi) {
            $admin = User::create([
                'username' => 'admin',
                'password' => $sandi,
                'harus_ganti_sandi' => true,
                'aktif' => true,
            ]);

            $admin->aturPeran([Peran::Admin->value]);

            return $admin;
        });

        Catat::tulis('pasang_aplikasi', 'users', $admin->id, ['username' => 'admin']);

        $this->line('');
        $this->info('Pemasangan selesai.');
        $this->line('');
        $this->line('  Akun Admin pertama');
        $this->line('  Username    : admin');
        $this->line('  Kata sandi  : '.$sandi);
        $this->line('');
        $this->warn('Kata sandi di atas hanya ditampilkan sekali. Catat sekarang.');
        $this->line('Saat login pertama, aplikasi akan meminta penggantian kata sandi.');
        $this->line('');
        $this->line('Langkah berikutnya:');
        $this->line('  1. Buka aplikasi lalu masuk dengan akun admin.');
        $this->line('  2. Isi menu Pengaturan (nama puskesmas, kabupaten, tahun aktif).');
        $this->line('  3. Periksa menu "Data perlu dicek" dan cocokkan nama yang belum dikenali.');
        $this->line('  4. Buka Pegawai & akun lalu tekan "Buat akun untuk N pegawai".');

        return self::SUCCESS;
    }
}
