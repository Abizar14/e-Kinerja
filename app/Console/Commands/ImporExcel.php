<?php

namespace App\Console\Commands;

use App\Models\Indikator;
use App\Support\Catat;
use App\Support\ImporExcel as Pembaca;
use Database\Seeders\DataAwalSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Impor angka SPM dan indikator mutu langsung dari file Excel puskesmas.
 *
 * Tidak menghapus apa pun: akun, pegawai, posyandu, dan angka yang sudah
 * diisi lewat aplikasi tetap aman. Indikator dicocokkan lewat kode
 * (SPM-01, MUT-K1-03, ...), jadi perintah ini aman dijalankan ulang
 * setelah file Excel dibetulkan.
 */
class ImporExcel extends Command
{
    protected $signature = 'ekinerja:impor-excel
                            {--spm= : Jalur file Excel SPM (mis. SPM_TC_2026.xlsx)}
                            {--mutu= : Jalur file Excel REKAP Indikator Mutu}
                            {--tahun= : Tahun indikator mutu (bawaan: dibaca dari judul sheet)}
                            {--timpa : Timpa juga angka yang sudah diisi atau diverifikasi lewat aplikasi}';

    protected $description = 'Impor angka SPM dan indikator mutu dari file Excel puskesmas';

    public function handle(): int
    {
        $berkasSpm = $this->option('spm');
        $berkasMutu = $this->option('mutu');

        if (! $berkasSpm && ! $berkasMutu) {
            $this->error('Isi --spm dan/atau --mutu. Contoh:');
            $this->line('  php artisan ekinerja:impor-excel --spm="SPM_TC_2026.xlsx" --mutu="REKAP_Indikator_Mutu_2026.xlsx"');

            return self::FAILURE;
        }

        $pembaca = new Pembaca;

        try {
            $spm = $berkasSpm ? $pembaca->bacaSpm($berkasSpm) : [];

            $mutu = [];
            if ($berkasMutu) {
                $tahun = (int) ($this->option('tahun') ?: Pembaca::tahunMutu($berkasMutu) ?: date('Y'));
                $mutu = $this->siapkanPj($pembaca->bacaMutu($berkasMutu, $tahun));
            }
        } catch (Throwable $e) {
            $this->error('Gagal membaca file Excel: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($berkasSpm) {
            $tahunSpm = implode(', ', array_unique(array_column($spm, 'tahun')));
            $this->info('SPM : '.count($spm).' indikator dibaca'.($tahunSpm ? " (tahun {$tahunSpm})" : '').'.');
        }

        if ($berkasMutu) {
            $this->info('Mutu: '.count($mutu).' indikator dibaca (tahun '.($mutu[0]['tahun'] ?? '-').').');
        }

        if ($spm === [] && $mutu === []) {
            $this->warn('Tidak ada indikator yang terbaca. Periksa apakah file dan nama sheet-nya benar.');

            return self::FAILURE;
        }

        $hitung = DB::transaction(
            fn () => (new DataAwalSeeder)->imporSpmMutu($spm, $mutu, (bool) $this->option('timpa'))
        );

        Catat::tulis('impor_excel', 'indikator', null, [
            'spm' => $berkasSpm ? basename($berkasSpm) : null,
            'mutu' => $berkasMutu ? basename($berkasMutu) : null,
            'jumlah' => $hitung,
        ]);

        $this->line('');
        $this->info('Tersimpan:');
        $label = [
            'indikator_spm' => 'Indikator SPM',
            'indikator_mutu' => 'Indikator mutu',
            'capaian' => 'Angka bulanan SPM',
            'capaian_mutu' => 'Angka bulanan mutu',
            'dilewati_isian_aplikasi' => 'Dilewati (sudah diisi lewat aplikasi)',
        ];
        foreach ($label as $kunci => $teks) {
            if (isset($hitung[$kunci])) {
                $this->line('  '.str_pad($teks, 38).': '.$hitung[$kunci]);
            }
        }

        if (($hitung['dilewati_isian_aplikasi'] ?? 0) > 0) {
            $this->line('  Pakai --timpa bila angka dari Excel memang harus menggantikannya.');
        }

        $kumulatif = $this->calonKumulatif($mutu);
        if ($kumulatif !== []) {
            $this->line('');
            $this->warn('Kemungkinan bersifat kumulatif (angkanya terus naik), tetapi masih diatur "bulanan":');
            foreach ($kumulatif as $kode => $nama) {
                $this->line('  - '.$kode.' '.mb_strimwidth($nama, 0, 70, '...'));
            }
            $this->line('  Bila benar, ubah "Sifat data" menjadi Kumulatif di menu Indikator & target.');
        }

        if ($pembaca->catatan !== []) {
            $this->line('');
            $this->warn('Angka yang perlu dicek di Excel ('.count($pembaca->catatan).'):');
            foreach ($pembaca->catatan as $satu) {
                $this->line('  - '.$satu);
            }
        }

        $this->line('');
        $this->line('Selesai. Buka menu Rekap SPM dan Rekap indikator mutu untuk melihat hasilnya.');

        return self::SUCCESS;
    }

    /**
     * Indikator yang angka bulanannya tidak pernah turun dan naik jauh
     * (mis. imunisasi 7% -> 82%) kemungkinan besar kumulatif. Hanya
     * disarankan; Admin yang memutuskan.
     *
     * @return array<string, string> kode => nama
     */
    private function calonKumulatif(array $mutu): array
    {
        $hasil = [];

        foreach ($mutu as $baris) {
            $nilai = array_values(array_filter($baris['bulanan'], fn ($n) => $n !== null));

            if (count($nilai) < 4 || end($nilai) - $nilai[0] < 30) {
                continue;
            }

            // Tidak pernah turun, dan naik di sebagian besar bulan (bukan
            // sekadar sekali melompat dari 0 ke 100).
            $naikTerus = true;
            $naik = 0;
            for ($i = 1; $i < count($nilai); $i++) {
                if ($nilai[$i] < $nilai[$i - 1]) {
                    $naikTerus = false;
                    break;
                }
                if ($nilai[$i] > $nilai[$i - 1]) {
                    $naik++;
                }
            }
            $naikTerus = $naikTerus && $naik >= (count($nilai) - 1) / 2;

            $sudahKumulatif = Indikator::query()
                ->where(['tahun' => $baris['tahun'], 'kode' => $baris['kode'], 'sifat' => 'kumulatif'])
                ->exists();

            if ($naikTerus && ! $sudahKumulatif) {
                $hasil[$baris['kode']] = $baris['nama'];
            }
        }

        return $hasil;
    }

    /**
     * PJ yang sudah diatur di aplikasi tidak diubah. Untuk indikator yang
     * belum punya PJ, nama di kolom PENANGGUNG JAWAB dicocokkan dengan
     * pegawai; yang tidak cocok masuk menu "Data perlu dicek".
     */
    private function siapkanPj(array $mutu): array
    {
        foreach ($mutu as $i => $baris) {
            $sudahAdaPj = Indikator::query()
                ->where(['tahun' => $baris['tahun'], 'kode' => $baris['kode']])
                ->whereHas('pj')
                ->exists();

            if ($sudahAdaPj || $baris['pj_teks'] === '') {
                continue;
            }

            $mutu[$i]['pj'] = array_values(array_filter(array_map('trim', explode('/', $baris['pj_teks']))));
        }

        return $mutu;
    }
}
