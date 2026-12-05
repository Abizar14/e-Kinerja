<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\BacaManajemen;
use App\Support\BacaMutuPkp;
use App\Support\BacaPkp;
use App\Support\BacaXlsx;
use App\Support\Catat;
use App\Support\CocokDefinisiMutu;
use App\Support\ImporManajemen;
use App\Support\ImporPkp as Simpan;
use Illuminate\Console\Command;
use Throwable;

/**
 * Impor indikator Penilaian Kinerja Puskesmas (PKP) dari berkas Excel PKP.
 *
 * Lembar yang dibaca: Klaster 1 (skor manajemen 0/4/7/10), Klaster 2-5,
 * dan pengembangan. Dari lembar Mutu hanya diambil definisi operasional dan
 * cara perhitungannya untuk melengkapi indikator mutu yang namanya mirip
 * (angka mutu tetap dari impor indikator mutu).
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

    protected $description = 'Impor indikator PKP (Klaster 1-5 dan UKM Pengembangan) dari Excel';

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');

        if (! is_file($berkas)) {
            $this->error("Berkas {$berkas} tidak ditemukan.");

            return self::FAILURE;
        }

        $tahun = (int) ($this->option('tahun') ?: Setting::tahunAktif());

        try {
            $xlsx = new BacaXlsx($berkas);
            $hasil = (new BacaPkp($xlsx))->baca();
            $manajemen = (new BacaManajemen($xlsx))->baca();
            $mutu = (new BacaMutuPkp($xlsx))->baca();
        } catch (Throwable $e) {
            $this->error('Berkas tidak bisa dibaca sebagai Excel PKP: '.$e->getMessage());

            return self::FAILURE;
        }

        foreach ($hasil['dilewati'] as $pesan) {
            $this->warn($pesan);
        }

        foreach ($manajemen['dilewati'] ?? [] as $pesan) {
            $this->warn('Klaster 1: '.$pesan);
        }

        foreach ($mutu['dilewati'] ?? [] as $pesan) {
            $this->warn($pesan);
        }

        $variabel = $manajemen['variabel'] ?? [];
        $kegiatanMutu = $mutu['kegiatan'] ?? [];

        if ($hasil['indikator'] === [] && $variabel === [] && $kegiatanMutu === []) {
            $this->error('Tidak ada indikator PKP yang terbaca.');

            return self::FAILURE;
        }

        if ($hasil['indikator'] !== []) {
            $this->info('Terbaca '.count($hasil['indikator']).' indikator dari lembar: '.implode(', ', array_keys($hasil['lembar'])).'.');
        }
        if ($variabel !== []) {
            $this->info('Terbaca '.count($variabel).' variabel manajemen dari lembar Klaster 1.');
        }
        if ($kegiatanMutu !== []) {
            $this->info('Terbaca '.count($kegiatanMutu).' kegiatan berdefinisi dari lembar Mutu.');
        }

        if ($this->option('coba')) {
            $this->table(
                ['Klaster', 'Baris', 'Indikator', 'Sasaran', 'Target', 'Hitung', 'Catatan'],
                array_map(fn ($b) => [
                    $b['kelompok'], $b['baris'], mb_substr($b['nama'], 0, 50),
                    $b['sasaran'], $b['target'] === null ? '-' : $b['operator'].' '.$b['target'].'%',
                    $b['hitung'], implode(' ', $b['catatan']),
                ], $hasil['indikator'])
            );
            if ($variabel !== []) {
                $this->table(
                    ['Baris', 'Kelompok', 'Variabel', 'Skala', 'Catatan'],
                    array_map(fn ($v) => [
                        $v['baris'], mb_substr($v['kelompok'], 0, 30), mb_substr($v['nama'], 0, 50),
                        implode('/', array_keys($v['skala'])), implode(' ', $v['catatan']),
                    ], $variabel)
                );
            }
            if ($kegiatanMutu !== []) {
                $pasangan = (new CocokDefinisiMutu($tahun))->cari($kegiatanMutu);
                $this->table(
                    ['Indikator mutu', 'Kegiatan di lembar Mutu', 'Kemiripan', 'Dipakai'],
                    array_map(fn ($p) => [
                        $p['indikator']->kode.' '.mb_substr($p['indikator']->nama, 0, 40),
                        'baris '.$p['kegiatan']['baris'].' '.mb_substr($p['kegiatan']['nama'], 0, 40),
                        round($p['skor'] * 100).'%', $p['yakin'] ? 'ya' : 'tidak (ragu)',
                    ], [
                        ...array_map(fn ($p) => $p + ['yakin' => true], $pasangan['cocok']),
                        ...array_map(fn ($p) => $p + ['yakin' => false], $pasangan['ragu']),
                    ])
                );
            }
            $this->line('Mode coba: tidak ada yang disimpan.');

            return self::SUCCESS;
        }

        $laporan = $hasil['indikator'] === []
            ? ['baru' => 0, 'diperbarui' => 0, 'ditautkan_spm' => 0, 'bulan_disimpan' => 0, 'bulan_dilewati' => 0, 'tautan' => [], 'perlu_dicek' => []]
            : (new Simpan($tahun))->simpan($hasil['indikator']);
        $lapK1 = $variabel === [] ? null : (new ImporManajemen($tahun))->simpan($variabel);
        $lapMutu = $kegiatanMutu === [] ? null : (new CocokDefinisiMutu($tahun))->simpan($kegiatanMutu);

        Catat::tulis('impor', 'indikator', null, [
            'sumber' => 'Excel PKP '.$tahun,
            'baru' => $laporan['baru'],
            'diperbarui' => $laporan['diperbarui'],
            'ditautkan_spm' => $laporan['ditautkan_spm'],
            'bulan_disimpan' => $laporan['bulan_disimpan'],
            'klaster1_variabel' => $lapK1 === null ? 0 : $lapK1['baru'] + $lapK1['diperbarui'],
            'definisi_mutu' => $lapMutu === null ? 0 : count($lapMutu['diisi']),
        ]);

        $this->info("Selesai untuk tahun {$tahun}: {$laporan['baru']} indikator baru, {$laporan['diperbarui']} diperbarui, "
            ."{$laporan['ditautkan_spm']} memakai angka SPM, {$laporan['bulan_disimpan']} angka bulan disimpan, "
            ."{$laporan['bulan_dilewati']} bulan dilewati karena sudah diisi lewat aplikasi.");

        if ($lapK1 !== null) {
            $this->info("Klaster 1 (manajemen): {$lapK1['baru']} variabel baru, {$lapK1['diperbarui']} diperbarui, "
                ."{$lapK1['bulan_disimpan']} skor bulan disimpan, {$lapK1['bulan_dilewati']} bulan dilewati karena sudah diisi lewat aplikasi.");
            $laporan['perlu_dicek'] = array_merge($laporan['perlu_dicek'], $lapK1['perlu_dicek']);
        }

        if ($lapMutu !== null) {
            $this->info('Lembar Mutu: definisi/cara hitung '.count($lapMutu['diisi']).' indikator mutu dilengkapi'
                .($lapMutu['sudah_lengkap'] > 0 ? ", {$lapMutu['sudah_lengkap']} sudah lengkap" : '')
                .'. Yang sudah terisi tidak ditimpa.');
            foreach ($lapMutu['diisi'] as $baris) {
                $this->line('  - '.$baris);
            }
            if ($lapMutu['ragu'] !== []) {
                $this->warn('Lembar Mutu: nama mirip tapi tidak yakin, tidak diisi (lengkapi lewat menu Indikator & target bila memang sama):');
                foreach ($lapMutu['ragu'] as $baris) {
                    $this->line('  - '.$baris);
                }
            }
        }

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
