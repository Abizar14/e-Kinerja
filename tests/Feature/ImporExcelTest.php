<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Pegawai;
use App\Support\Rekap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Perintah ekinerja:impor-excel membaca file Excel tanpa Python. */
class ImporExcelTest extends TestCase
{
    use RefreshDatabase;

    /** Hanya pengaturan dan kelompok, tanpa indikator contoh. */
    private function seedDasar(): void
    {
        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
    }

    private function impor(array $opsi = []): void
    {
        $this->artisan('ekinerja:impor-excel', array_merge([
            '--spm' => base_path('tests/Fixtures/impor_spm.xlsx'),
            '--mutu' => base_path('tests/Fixtures/impor_mutu.xlsx'),
        ], $opsi))->assertSuccessful();
    }

    public function test_spm_dari_excel_langsung_masuk_rekap(): void
    {
        $this->seedDasar();
        $this->impor();

        $spm = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();
        $rekap = Rekap::indikator($spm);

        $this->assertSame(100.0, (float) $spm->target);
        $this->assertSame(305.0, $rekap['total']);
        $this->assertSame(63.15, $rekap['persen_dkk']);

        // Sel berisi spasi tidak dihitung sebagai bulan terisi.
        $spm06 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();
        $this->assertSame(1, Capaian::query()->where('indikator_id', $spm06->id)->count());
        $this->assertSame(20195.0, (float) $spm06->sasaran_dkk);
    }

    public function test_mutu_dari_excel_dengan_format_angka_campur(): void
    {
        $this->seedDasar();
        $this->impor();

        // Baris tanpa nama indikator (MANAJEMEN SDM) dilewati, jadi SPJ menjadi nomor 2.
        $kode = Indikator::query()->tahun(2026)->label('MUTU')->orderBy('kode')->pluck('kode')->all();
        $this->assertContains('MUT-K1-01', $kode);
        $this->assertContains('MUT-K1-02', $kode);
        $this->assertContains('MUT-PPI-01', $kode);
        $this->assertNotContains('MUT-K1-03', $kode);
        $this->assertNotContains('MUT-PPI-02', $kode, 'Blok tanda tangan tidak boleh terbaca sebagai indikator.');

        $laporan = Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K1-01'])->firstOrFail();
        $this->assertSame(85.0, (float) $laporan->target);

        $rekap = Rekap::indikator($laporan);
        // "86,67 %", 0.8667, 0.9, "86.67%", "86,67 %", "90,00 %" -> rata-rata 87,78
        $this->assertSame(87.78, $rekap['semester'][1]['persen']);
        $this->assertSame(86.0, $rekap['semester'][2]['persen']);
        $this->assertSame('Contoh analisa', $rekap['analisa_terakhir']['analisa']);

        $spj = Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K1-02'])->firstOrFail();
        $this->assertSame('<=', $spj->operator);
        $this->assertSame(2.0, (float) $spj->target);
        $this->assertTrue((bool) $spj->profil);
    }

    public function test_impor_ulang_tidak_menggandakan_dan_tidak_menimpa_isian_aplikasi(): void
    {
        $this->seedDasar();
        $this->impor();

        $jumlahIndikator = Indikator::query()->count();

        $spm = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();
        $admin = $this->buatAkun(['admin']);
        $januari = Capaian::query()->where(['indikator_id' => $spm->id, 'bulan' => 1])->firstOrFail();
        $januari->update(['pembilang' => 40, 'nilai' => 40, 'diisi_oleh' => $admin->id]);

        $this->impor();

        $this->assertSame($jumlahIndikator, Indikator::query()->count());
        $this->assertSame(40.0, (float) $januari->fresh()->pembilang, 'Angka isian aplikasi tidak boleh ditimpa.');

        $this->impor(['--timpa' => true]);
        $this->assertSame(31.0, (float) $januari->fresh()->pembilang);
    }

    public function test_bulan_yang_dikosongkan_di_excel_ikut_hilang(): void
    {
        $this->seedDasar();
        $this->impor();

        $spm = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();
        Capaian::create(['indikator_id' => $spm->id, 'bulan' => 2, 'pembilang' => 5, 'nilai' => 5, 'status' => 'terkirim']);

        $this->impor();

        $this->assertSame([1], Capaian::query()->where('indikator_id', $spm->id)->pluck('bulan')->all());
    }

    public function test_pj_dicocokkan_dari_kolom_penanggung_jawab(): void
    {
        $this->seedDasar();
        Pegawai::create(['nama' => 'Petugas Uji', 'aktif' => true]);

        $this->impor();

        $indikator = Indikator::query()->where(['tahun' => 2026, 'kode' => 'MUT-K1-01'])->firstOrFail();
        $this->assertSame(['Petugas Uji'], $indikator->pj->pluck('nama')->all());
    }

    public function test_file_tidak_ada_memberi_pesan_jelas(): void
    {
        $this->artisan('ekinerja:impor-excel', ['--spm' => 'tidak-ada.xlsx'])
            ->expectsOutputToContain('File tidak ditemukan')
            ->assertFailed();
    }
}
