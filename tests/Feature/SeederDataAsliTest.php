<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes angka-angka data asli puskesmas (poin 10.1 pada daftar kebutuhan).
 *
 * Tes ini hanya berjalan bila berkas database/seed/data_awal.json sudah ada.
 * Bila belum, tes dilewati dengan keterangan, bukan dianggap gagal.
 */
class SeederDataAsliTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanDataAsli(): void
    {
        $berkas = database_path('seed/data_awal.json');

        if (! is_file($berkas)) {
            $this->markTestSkipped(
                'Berkas database/seed/data_awal.json belum ada. '
                .'Salin berkas tersebut ke folder database/seed lalu jalankan tes ini lagi.'
            );
        }

        config(['ekinerja.berkas_data_awal' => $berkas]);

        $this->seed();
    }

    public function test_jumlah_data_asli_sesuai_rekap(): void
    {
        $this->siapkanDataAsli();

        $this->assertSame(66, Pegawai::query()->count(), 'Jumlah pegawai harus 66.');

        $this->assertSame(
            103,
            PegawaiAlias::query()->count(),
            'Jumlah alias harus 103. Bila kurang, berarti ada alias kembar yang hanya berbeda '
            .'huruf besar/kecil; periksa daftar "Data perlu dicek" untuk melihatnya.'
        );

        $this->assertSame(37, Lokasi::query()->count(), 'Jumlah posyandu harus 37.');

        $this->assertSame(
            24,
            Indikator::query()->label('SPM')->count(),
            'Indikator SPM harus 24 (12 indikator untuk tahun 2025 dan 2026).'
        );

        $this->assertSame(
            63,
            Indikator::query()->tahun(2026)->label('MUTU')->count(),
            'Indikator mutu tahun 2026 harus 63.'
        );
    }

    public function test_sasaran_dkk_spm_06_tahun_2026(): void
    {
        $this->siapkanDataAsli();

        $spm06 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();

        $this->assertSame(20195.0, (float) $spm06->sasaran_dkk);
    }

    public function test_pj_indikator_mutu_k1_03(): void
    {
        $this->siapkanDataAsli();

        $indikator = Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K1-03'])->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['Ni Ketut Asri Hartini', 'Nadia Rosselini'],
            $indikator->pj->pluck('nama')->all()
        );
    }

    public function test_label_pkp_menempel_pada_sembilan_nomor_spm(): void
    {
        $this->siapkanDataAsli();

        $berlabelPkp = Indikator::query()
            ->tahun(2026)
            ->label('SPM')
            ->label('PKP')
            ->orderBy('kode')
            ->pluck('kode')
            ->all();

        $this->assertSame(
            ['SPM-01', 'SPM-02', 'SPM-03', 'SPM-05', 'SPM-07', 'SPM-08', 'SPM-09', 'SPM-11', 'SPM-12'],
            $berlabelPkp
        );
    }
}
