<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\BacaPkp;
use App\Support\BacaXlsx;
use App\Support\Catat;
use App\Support\ImporPkp as Simpan;
use Illuminate\Console\Command;
use Throwable;

/**
 * Impor indikator Penilaian Kinerja Puskesmas (PKP) dari berkas Excel PKP.
 *
 * Lembar yang dibaca: Klaster 2, Klaster 3, Klaster 4, Klaster 5, dan
 * pengembangan. Klaster 1 (skor manajemen) dan lembar Mutu belum dibaca.
 *
 * Aman diulang: indikator dicocokkan dengan nama dan klasternya, dan angka
 * bulan yang sudah diisi lewat aplikasi tidak ditimpa.
 */
class ImporPkp extends Command
{
    protected $signature = 'ekinerja:impor-pkp
                            {berkas : Berkas Excel PKP (.xlsx)}
                            {--tahun= : Tahun indikator (bawaan: tahun aktif di Pengaturan)}
                            {--coba : Hanya tampilkan hasil baca, tanpa menyimpan}';

    protected $description = 'Impor indikator PKP (Klaster 2-5 dan UKM Pengembangan) dari Excel';

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');

        if (! is_file($berkas)) {
            $this->error("Berkas {$berkas} tidak ditemukan.");

            return self::FAILURE;
        }

        $tahun = (int) ($this->option('tahun') ?: Setting::tahunAktif());

        try {
            $hasil = (new BacaPkp(new BacaXlsx($berkas)))->baca();
        } catch (Throwable $e) {
            $this->error('Berkas tidak bisa dibaca sebagai Excel PKP: '.$e->getMessage());

            return self::FAILURE;
        }

        foreach ($hasil['dilewati'] as $pesan) {
            $this->warn($pesan);
        }

        if ($hasil['indikator'] === []) {
            $this->error('Tidak ada indikator PKP yang terbaca.');

            return self::FAILURE;
        }

        $this->info('Terbaca '.count($hasil['indikator']).' indikator dari lembar: '.implode(', ', array_keys($hasil['lembar'])).'.');

        if ($this->option('coba')) {
            $this->table(
                ['Klaster', 'Baris', 'Indikator', 'Sasaran', 'Target', 'Hitung', 'Catatan'],
                array_map(fn ($b) => [
                    $b['kelompok'], $b['baris'], mb_substr($b['nama'], 0, 50),
                    $b['sasaran'], $b['target'] === null ? '-' : $b['operator'].' '.$b['target'].'%',
                    $b['hitung'], implode(' ', $b['catatan']),
                ], $hasil['indikator'])
            );
            $this->line('Mode coba: tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        $laporan = (new Simpan($tahun))->simpan($hasil['indikator']);

        Catat::tulis('impor', 'indikator', null, [
            'sumber' => 'Excel PKP '.$tahun,
            'baru' => $laporan['baru'],
            'diperbarui' => $laporan['diperbarui'],
            'ditautkan_spm' => $laporan['ditautkan_spm'],
            'bulan_disimpan' => $laporan['bulan_disimpan'],
        ]);

        $this->info("Selesai untuk tahun {$tahun}: {$laporan['baru']} indikator baru, {$laporan['diperbarui']} diperbarui, "
            ."{$laporan['ditautkan_spm']} memakai angka SPM, {$laporan['bulan_disimpan']} angka bulan disimpan, "
            ."{$laporan['bulan_dilewati']} bulan dilewati karena sudah diisi lewat aplikasi.");

        if ($laporan['tautan'] !== []) {
            $this->newLine();
            $this->line('Indikator PKP yang memakai angka SPM (tidak dibuat dua kali):');
            foreach ($laporan['tautan'] as $baris) {
                $this->line('  - '.$baris);
            }
        }

        if ($laporan['perlu_dicek'] !== []) {
            $this->newLine();
            $this->warn('Perlu dicek ('.count($laporan['perlu_dicek']).'):');
            foreach ($laporan['perlu_dicek'] as $baris) {
                $this->line('  - '.$baris);
            }
        }

        return self::SUCCESS;
    }
}
