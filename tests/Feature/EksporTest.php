<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Setting;
use App\Support\BacaXlsx;
use App\Support\TulisXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ekspor rekap ke Excel dan penulis .xlsx. */
class EksporTest extends TestCase
{
    use RefreshDatabase;

    private array $berkas = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
    }

    protected function tearDown(): void
    {
        foreach ($this->berkas as $jalur) {
            @unlink($jalur);
        }

        parent::tearDown();
    }

    private function jalur(): string
    {
        return $this->berkas[] = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
    }

    private function indikator(string $kode, string $label, array $atribut = []): Indikator
    {
        $indikator = Indikator::create($atribut + [
            'tahun' => 2026,
            'kode' => $kode,
            'nama' => 'Indikator uji '.$kode,
            'kelompok_id' => Kelompok::where('kode', 'K2')->value('id'),
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => 100,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $indikator->aturLabel([$label]);

        return $indikator;
    }

    private function isi(Indikator $indikator, int $bulan, float $pembilang, ?float $penyebut = null): void
    {
        $c = new Capaian(['indikator_id' => $indikator->id, 'bulan' => $bulan]);
        $c->pembilang = $pembilang;
        $c->penyebut = $penyebut;
        $c->hitungNilai($indikator);
        $c->status = 'terkirim';
        $c->save();
    }

    public function test_penulis_xlsx_dapat_dibaca_ulang(): void
    {
        $x = new TulisXlsx();
        $x->lembar('Data: uji/1', [10, 30]);
        $x->baris(['Judul'], ['tebal' => true]);
        $x->gabung('A1:B1');
        $x->baris(['Teks <&> "kutip"', 12.5, 7, null, '=1+1', "baris\nbaru"], ['garis' => true]);
        $x->baris([['nilai' => 99.125, 'gaya' => ['format' => '0.00', 'isi' => 'C6EFCE']]]);
        $x->bekukan(1, 1);
        $x->lembar('Data: uji/1');
        $x->baris(['lembar kedua']);

        $jalur = $this->jalur();
        $x->simpan($jalur);

        $baca = new BacaXlsx($jalur);
        $this->assertSame(['Data uji 1', 'Data uji 1 (2)'], $baca->namaSheet());

        $isi = $baca->isiSheet('Data uji 1');
        $this->assertSame('Judul', $isi[1][1]);
        $this->assertSame('Teks <&> "kutip"', $isi[2][1]);
        $this->assertSame(12.5, $isi[2][2]);
        $this->assertSame(7.0, $isi[2][3]);
        $this->assertArrayNotHasKey(4, $isi[2]);
        // Isian berawalan "=" tetap teks, tidak menjadi rumus.
        $this->assertSame('=1+1', $isi[2][5]);
        $this->assertSame(99.125, $isi[3][1]);
        $this->assertSame('lembar kedua', $baca->isiSheet('Data uji 1 (2)')[1][1]);

        $this->assertSame('AA', TulisXlsx::kolom(27));
        $this->assertSame('Z', TulisXlsx::kolom(26));
    }

    public function test_unduh_spm_mutu_dan_pkp(): void
    {
        $spm = $this->indikator('SPM-01', 'SPM', ['tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang', 'sasaran_riil' => 120]);
        $this->isi($spm, 1, 10);
        $this->isi($spm, 2, 20);
        $mutu = $this->indikator('MUT-K2-01', 'MUTU');
        $this->isi($mutu, 1, 5, 10);
        $pkp = $this->indikator('PKP-K2-01', 'PKP', ['tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang',
            'sasaran_riil' => 100, 'target' => 50, 'pkp_jalur' => ['K2', 'PELAYANAN UJI']]);
        $this->isi($pkp, 1, 25);

        $akun = $this->buatAkun(['dinkes']);

        foreach (['spm', 'mutu', 'pkp'] as $jenis) {
            $respons = $this->actingAs($akun)->get(route('ekspor.unduh', ['jenis' => $jenis, 'tahun' => 2026]));
            $respons->assertOk();
            $this->assertStringContainsString('spreadsheetml', $respons->headers->get('Content-Type'));
            $this->assertStringContainsString('rekap-'.$jenis.'-2026', $respons->headers->get('Content-Disposition'));

            $jalur = $this->jalur();
            copy($respons->getFile()->getPathname(), $jalur);
            $baca[$jenis] = new BacaXlsx($jalur);
        }

        // SPM: Jan 10, Feb 20, total 30, 25% dari sasaran riil 120.
        $isi = $baca['spm']->isiSheet('SPM 2026');
        $this->assertSame('Indikator uji SPM-01', $isi[5][3]);
        $this->assertSame(10.0, $isi[5][8]);
        $this->assertSame(20.0, $isi[5][9]);
        $this->assertSame(30.0, $isi[5][20]);
        $this->assertSame(25.0, $isi[5][21]);

        // Mutu: baris kelompok lalu indikator; Jan 50%.
        $this->assertSame(['Mutu 2026', 'Pembilang-penyebut'], $baca['mutu']->namaSheet());
        $isi = $baca['mutu']->isiSheet('Mutu 2026');
        $this->assertSame('MUT-K2-01', $isi[6][2]);
        $this->assertSame(50.0, $isi[6][5]);

        // PKP: ringkasan + satu lembar klaster; cakupan 25 / (100 x 50%) = 50%.
        $nama = $baca['pkp']->namaSheet();
        $this->assertSame('Ringkasan', $nama[0]);
        $this->assertCount(2, $nama);
        $baris = collect($baca['pkp']->isiSheet($nama[1]))->first(fn ($b) => ($b[2] ?? null) === 'Indikator uji PKP-K2-01');
        $this->assertSame(50.0, $baris[5]);
        $this->assertSame(50.0, $baris[20]);

        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'unduh', 'objek' => 'ekspor']);
    }

    public function test_halaman_ekspor_dan_tombol_di_rekap(): void
    {
        $akun = $this->buatAkun(['pj_program']);

        $this->actingAs($akun)->get(route('ekspor.index'))
            ->assertOk()
            ->assertSee('Standar Pelayanan Minimal')
            ->assertSee(route('ekspor.unduh', ['jenis' => 'pkp', 'tahun' => 2026]), false);

        $this->get(route('rekap.mutu'))->assertSee(route('ekspor.unduh', ['jenis' => 'mutu', 'tahun' => 2026]), false);
        $this->get(route('ekspor.index'))->assertSee('Ekspor Excel');
        $this->get('/laporan/ekspor/lain')->assertNotFound();
    }
}
