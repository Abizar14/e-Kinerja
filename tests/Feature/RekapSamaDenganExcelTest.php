<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Support\Rekap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Angka rekap SPM dan mutu harus sama dengan rumus di file Excel puskesmas
 * (SPM_TC_2026.xlsx dan REKAP_Indikator_Mutu_2026.xlsx).
 */
class RekapSamaDenganExcelTest extends TestCase
{
    use RefreshDatabase;

    private function seedDari(array $isi): void
    {
        $berkas = tempnam(sys_get_temp_dir(), 'data_awal_').'.json';
        file_put_contents($berkas, json_encode($isi));

        config(['ekinerja.berkas_data_awal' => $berkas]);
        $this->seed();

        @unlink($berkas);
    }

    public function test_spm_langsung_tampil_dan_persen_dkk_sama_dengan_excel(): void
    {
        // SPM 1 tahun 2026: Jan-Okt terisi, sasaran DKK 483, target ditulis 1 (=100%).
        $this->seedDari(['spm' => [[
            'tahun' => 2026,
            'kode_spm' => 'SPM 1',
            'nama' => 'Ibu hamil mendapatkan pelayanan ibu hamil sesuai standar',
            'target' => 1,
            'sasaran_riil' => null,
            'sasaran_dkk' => 483,
            'bulanan' => [31, 35, 31, 20, 27, 26, 36, 34, 35, 30, null, null],
        ]]]);

        $spm = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();

        $this->assertSame(100.0, (float) $spm->target, 'Target 1 di Excel berarti 100%.');
        $this->assertSame(10, Capaian::query()->where('indikator_id', $spm->id)->count());

        $rekap = Rekap::indikator($spm);

        // Excel: TOTAL CAPAIAN =SUM(E4:P4) = 305, Capaian (%) DKK = 305/483 = 63,15%.
        $this->assertSame(305.0, $rekap['total']);
        $this->assertSame(63.15, $rekap['persen_dkk']);
        $this->assertNull($rekap['persen_riil']);
    }

    public function test_mutu_dari_excel_dihitung_rata_rata_seperti_excel(): void
    {
        $this->seedDari(['mutu' => [[
            'kode' => 'MUT-K1-02',
            'kelompok' => 'K1',
            'nama' => 'Pengumpulan Laporan Bulanan Tepat Waktu',
            'target' => 85,
            'operator' => '>=',
            'bulanan' => [86.67, 86.67, 90, 86.67, 86.67, 90, 86, 85, 87, null, null, null],
            'analisa' => 'Contoh analisa',
            'rtl' => 'Contoh RTL',
        ]]]);

        $mutu = Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K1-02'])->firstOrFail();
        $rekap = Rekap::indikator($mutu);

        // Excel: TOTAL % semester 1 =AVERAGE(G8:L8).
        $this->assertSame(87.78, $rekap['semester'][1]['persen']);
        $this->assertSame(86.0, $rekap['semester'][2]['persen']);
        $this->assertSame(87.19, $rekap['total']);
        $this->assertTrue(Rekap::tercapai($mutu, $rekap['total']));

        $this->assertSame(9, $rekap['analisa_terakhir']['bulan']);
        $this->assertSame('Contoh analisa', $rekap['analisa_terakhir']['analisa']);
    }

    public function test_mutu_yang_diisi_pembilang_penyebut_tetap_memakai_rasio(): void
    {
        $this->seedDari(['mutu' => [[
            'kode' => 'MUT-K1-01',
            'kelompok' => 'K1',
            'nama' => 'Indikator uji',
            'target' => 80,
            'operator' => '>=',
        ]]]);

        $mutu = Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K1-01'])->firstOrFail();

        foreach ([1 => [9, 10], 2 => [1, 90]] as $bulan => [$pb, $py]) {
            $c = new Capaian(['indikator_id' => $mutu->id, 'bulan' => $bulan, 'pembilang' => $pb, 'penyebut' => $py]);
            $c->hitungNilai($mutu);
            $c->save();
        }

        // (9 + 1) / (10 + 90) = 10%, bukan rata-rata (90% + 1,11%) / 2.
        $this->assertSame(10.0, Rekap::indikator($mutu)['total']);
    }

    private function indikatorRasio(array $atribut = []): Indikator
    {
        $this->seedDari(['mutu' => [array_merge([
            'kode' => 'MUT-K2-04',
            'kelompok' => 'K2',
            'nama' => 'Imunisasi dasar lengkap',
            'target' => 95,
            'operator' => '>=',
        ], $atribut)]]);

        return Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K2-04'])->firstOrFail();
    }

    public function test_indikator_kumulatif_memakai_nilai_bulan_terakhir(): void
    {
        $imunisasi = $this->indikatorRasio([
            'bulanan' => [7.6, 17.12, 24.32, 36.26, 42.12, 52.48, 63.29, 75.23, 82.43, null, null, null],
        ]);
        $imunisasi->update(['sifat' => 'kumulatif']);

        $rekap = Rekap::indikator($imunisasi->fresh());

        $this->assertSame(52.48, $rekap['semester'][1]['persen']);
        $this->assertSame(82.43, $rekap['semester'][2]['persen']);
        $this->assertSame(82.43, $rekap['total']);
        $this->assertSame('mendekati', Rekap::status($imunisasi, $rekap['total']));
    }

    public function test_bulan_impor_dan_bulan_isian_web_dalam_satu_tahun(): void
    {
        // Jan-Jun impor Excel (persen saja), Jul-Agu diisi di web (pembilang/penyebut).
        $mutu = $this->indikatorRasio([
            'target' => 80,
            'bulanan' => [80, 90, 70, 80, 90, 70, null, null, null, null, null, null],
        ]);

        foreach ([7 => [9, 10], 8 => [1, 90]] as $bulan => [$pb, $py]) {
            $c = new Capaian(['indikator_id' => $mutu->id, 'bulan' => $bulan, 'pembilang' => $pb, 'penyebut' => $py]);
            $c->hitungNilai($mutu);
            $c->save();
        }

        $rekap = Rekap::indikator($mutu);

        $this->assertSame(80.0, $rekap['semester'][1]['persen'], 'Semester impor: rata-rata persen.');
        $this->assertTrue($rekap['semester'][1]['rata_rata']);
        $this->assertSame(10.0, $rekap['semester'][2]['persen'], 'Semester isian web: (9+1)/(10+90).');
        $this->assertFalse($rekap['semester'][2]['rata_rata']);
        $this->assertTrue($rekap['rata_rata_persen']);
    }

    public function test_status_warna_mengikuti_prd_r4(): void
    {
        $naik = new Indikator(['target' => 100, 'operator' => '>=']);
        $this->assertSame('tercapai', Rekap::status($naik, 100));
        $this->assertSame('mendekati', Rekap::status($naik, 80));
        $this->assertSame('kurang', Rekap::status($naik, 79.99));

        $turun = new Indikator(['target' => 2, 'operator' => '<=']);
        $this->assertSame('tercapai', Rekap::status($turun, 2));
        $this->assertSame('mendekati', Rekap::status($turun, 2.5));
        $this->assertSame('kurang', Rekap::status($turun, 2.6));
        $this->assertNull(Rekap::status($turun, null));
    }
}
