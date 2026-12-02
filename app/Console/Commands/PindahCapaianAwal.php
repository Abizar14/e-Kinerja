<?php

namespace App\Console\Commands;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Support\Catat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Memindahkan angka bulanan dari data lama (tabel capaian_awal, hasil impor
 * Excel pada Fase 0) ke tabel capaian yang dipakai Fase 1.
 *
 * Aman dijalankan berulang: baris yang sudah ada tidak ditimpa, kecuali
 * dijalankan dengan --timpa.
 */
class PindahCapaianAwal extends Command
{
    protected $signature = 'ekinerja:pindah-capaian-awal {--timpa : Timpa baris capaian yang sudah ada}';

    protected $description = 'Pindahkan angka bulanan hasil impor Excel ke tabel capaian Fase 1';

    public function handle(): int
    {
        $awal = DB::table('capaian_awal')->orderBy('indikator_id')->orderBy('bulan')->get();

        if ($awal->isEmpty()) {
            $this->warn('Tabel capaian_awal kosong. Tidak ada yang perlu dipindahkan.');

            return self::SUCCESS;
        }

        $dipindah = 0;
        $dilewati = 0;

        foreach ($awal as $baris) {
            $indikator = Indikator::find($baris->indikator_id);

            if (! $indikator) {
                $dilewati++;

                continue;
            }

            $tujuan = Capaian::firstOrNew([
                'indikator_id' => $indikator->id,
                'bulan' => (int) $baris->bulan,
            ]);

            if ($tujuan->exists && ! $this->option('timpa')) {
                $dilewati++;

                continue;
            }

            // Data lama hanya berisi satu angka, yaitu jumlah layanan bulan itu.
            $tujuan->pembilang = $baris->nilai;
            $tujuan->hitungNilai($indikator);
            $tujuan->status = 'terkirim';
            $tujuan->save();

            $dipindah++;
        }

        Catat::tulis('pindah_capaian_awal', 'capaian', null, [
            'dipindah' => $dipindah,
            'dilewati' => $dilewati,
        ]);

        $this->info('Selesai. '.$dipindah.' baris dipindahkan, '.$dilewati.' dilewati.');

        if ($dilewati > 0 && ! $this->option('timpa')) {
            $this->line('Baris dilewati karena sudah ada isinya. Pakai --timpa bila ingin menggantinya.');
        }

        return self::SUCCESS;
    }
}
