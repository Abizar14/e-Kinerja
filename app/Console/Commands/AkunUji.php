<?php

namespace App\Console\Commands;

use App\Models\Indikator;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\User;
use App\Support\Catat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Membuat akun untuk uji terima Fase 1 (lihat docs/PROGRES.md bagian 3).
 *
 * Akun memakai pegawai bernama "Uji ...", jadi tidak tercampur dengan
 * pegawai asli. Hapus lagi dengan --hapus sebelum aplikasi dipakai sungguhan.
 */
class AkunUji extends Command
{
    protected $signature = 'ekinerja:akun-uji
                            {--sandi=Uji12345 : Kata sandi untuk semua akun uji}
                            {--hapus : Hapus semua akun dan pegawai uji}';

    protected $description = 'Buat (atau hapus) akun uji Admin, Kepala Puskesmas, Tim Mutu, PJ Program, dan Dinkes';

    /** username => [nama pegawai, peran, jabatan] */
    public const AKUN = [
        'uji.admin' => ['Uji Admin', 'admin', 'Admin aplikasi'],
        'uji.kapus' => ['Uji Kepala Puskesmas', 'kapus', 'Kepala Puskesmas'],
        'uji.mutu' => ['Uji Tim Mutu', 'tim_mutu', 'Tim Mutu'],
        'uji.pj' => ['Uji PJ Program', 'pj_program', 'PJ Program'],
        'uji.dinkes' => ['Uji Dinkes', 'dinkes', 'Dinas Kesehatan'],
    ];

    /** Indikator yang dipegang akun uji.pj, bila ada di tahun aktif. */
    public const INDIKATOR_PJ = ['SPM-01', 'MUT-K1-02', 'MUT-K2-04', 'MUT-K5-07'];

    public function handle(): int
    {
        return $this->option('hapus') ? $this->hapus() : $this->buat();
    }

    private function buat(): int
    {
        $sandi = (string) $this->option('sandi');
        $minimal = (int) config('ekinerja.sandi.panjang_minimal', 8);

        if (mb_strlen($sandi) < $minimal) {
            $this->error("Kata sandi minimal {$minimal} karakter.");

            return self::FAILURE;
        }

        $tahun = (int) (Setting::ambil('tahun_aktif') ?: date('Y'));

        $indikatorPj = DB::transaction(function () use ($sandi, $tahun) {
            foreach (self::AKUN as $username => [$nama, $peran, $jabatan]) {
                $akun = User::query()->where('username', $username)->first();
                $pegawai = $akun?->pegawai
                    ?? Pegawai::query()->firstOrCreate(['nama' => $nama], ['profesi' => 'Uji', 'jabatan' => $jabatan, 'aktif' => true]);

                $akun ??= new User(['username' => $username]);
                $akun->fill([
                    'pegawai_id' => $pegawai->id,
                    'password' => $sandi,
                    'harus_ganti_sandi' => false,
                    'aktif' => true,
                ]);
                $akun->gagal_login = 0;
                $akun->kunci_sampai = null;
                $akun->save();
                $akun->aturPeran([$peran]);
            }

            // PJ uji ditambahkan ke beberapa indikator; PJ asli tetap ada.
            $pegawaiPj = User::query()->where('username', 'uji.pj')->first()->pegawai_id;
            $indikator = Indikator::query()
                ->where('tahun', $tahun)
                ->whereIn('kode', self::INDIKATOR_PJ)
                ->get();

            foreach ($indikator as $satu) {
                $satu->pj()->syncWithoutDetaching([$pegawaiPj]);
            }

            return $indikator->pluck('kode')->sort()->values()->all();
        });

        Catat::tulis('buat_akun_uji', 'users', null, ['username' => array_keys(self::AKUN)]);

        $this->info('Akun uji siap. Kata sandi semua akun: '.$sandi);
        $this->table(
            ['Username', 'Peran', 'Dipakai untuk (docs/PROGRES.md bagian 3)'],
            [
                ['uji.admin', 'Admin', 'A, B: impor, pengaturan indikator, Data perlu dicek, Log aktivitas'],
                ['uji.kapus', 'Kepala Puskesmas', 'B: menetapkan indikator yang diubah'],
                ['uji.mutu', 'Tim Mutu', 'B, D: ubah indikator, verifikasi, buka kunci, isi bulan lewat batas'],
                ['uji.pj', 'PJ Program', 'C: isi capaian bulanan indikator miliknya'],
                ['uji.dinkes', 'Dinkes', 'F: hanya melihat rekap'],
            ]
        );

        if ($indikatorPj === []) {
            $this->warn("Belum ada indikator {$tahun} untuk uji.pj. Jalankan impor Excel dulu, lalu ulangi perintah ini.");
        } else {
            $this->line("uji.pj menjadi PJ indikator {$tahun}: ".implode(', ', $indikatorPj).'.');
        }

        $this->line('');
        $this->warn('Hapus akun uji sebelum aplikasi dipakai sungguhan: php artisan ekinerja:akun-uji --hapus');

        return self::SUCCESS;
    }

    private function hapus(): int
    {
        $akun = User::query()->whereIn('username', array_keys(self::AKUN))->get();
        $namaPegawai = array_column(self::AKUN, 0);

        // Dicatat sebelum akun dihapus.
        Catat::tulis('hapus_akun_uji', 'users', null, ['jumlah' => $akun->count()]);

        DB::transaction(function () use ($akun, $namaPegawai) {
            $idPegawai = $akun->pluck('pegawai_id')->filter()
                ->merge(Pegawai::query()->whereIn('nama', $namaPegawai)->where('profesi', 'Uji')->pluck('id'))
                ->unique()->all();

            DB::table('indikator_pj')->whereIn('pegawai_id', $idPegawai)->delete();
            DB::table('user_peran')->whereIn('user_id', $akun->pluck('id'))->delete();
            User::query()->whereIn('id', $akun->pluck('id'))->delete();
            Pegawai::query()->whereIn('id', $idPegawai)->delete();
        });

        $this->info($akun->count().' akun uji dihapus.');
        $this->line('Angka capaian yang diisi saat uji tidak ikut terhapus. Hapus atau betulkan lewat menu Input capaian bila perlu.');

        return self::SUCCESS;
    }
}
