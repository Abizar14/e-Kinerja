<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Indikator "terlaksana atau tidak": PJ memilih Ya/Tidak, disimpan 1/1 atau 0/1. */
class YaTidakTest extends TestCase
{
    use RefreshDatabase;

    private Indikator $indikator;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
        Carbon::setTestNow('2026-04-02 10:00:00');

        $this->indikator = $this->indikator('MUT-YT-01', ['ya_tidak' => true, 'nama' => 'Rapat fiktif terlaksana']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function indikator(string $kode, array $atribut = []): Indikator
    {
        $indikator = Indikator::create($atribut + [
            'tahun' => 2026,
            'kode' => $kode,
            'nama' => 'Indikator '.$kode,
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => 100,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $indikator->aturLabel(['MUTU']);

        return $indikator;
    }

    private function simpan($akun, array $isi)
    {
        return $this->actingAs($akun)->post(route('capaian.simpan'), [
            'tahun' => 2026,
            'bulan' => 3,
            'capaian' => [$this->indikator->id => $isi],
        ]);
    }

    private function baris(): ?Capaian
    {
        return Capaian::where('indikator_id', $this->indikator->id)->where('bulan', 3)->first();
    }

    public function test_pj_memilih_ya_atau_tidak(): void
    {
        $pj = $this->buatAkun(['pj_program']);
        $this->indikator->pj()->attach($pj->pegawai_id);

        $this->actingAs($pj)->get(route('capaian.index', ['bulan' => 3]))
            ->assertOk()
            ->assertSee('Ya, terlaksana')
            ->assertSee('Tidak terlaksana')
            ->assertDontSee('name="capaian['.$this->indikator->id.'][penyebut]"', false);

        // Ya = 1/1 = 100%. Penyebut dari formulir diabaikan.
        $this->simpan($pj, ['ya_tidak' => 'ya', 'pembilang' => '7', 'penyebut' => '9'])->assertSessionHasNoErrors();
        $this->assertSame([1.0, 1.0, 100.0], [(float) $this->baris()->pembilang, (float) $this->baris()->penyebut, (float) $this->baris()->nilai]);

        // Tidak = 0/1 = 0%, di bawah target: analisa dan RTL wajib.
        $this->simpan($pj, ['ya_tidak' => 'tidak']);
        $this->assertSame(100.0, (float) $this->baris()->nilai);

        $this->simpan($pj, ['ya_tidak' => 'tidak', 'analisa' => 'Petugas cuti', 'rtl' => 'Jadwal ulang']);
        $this->assertSame([0.0, 1.0, 0.0], [(float) $this->baris()->pembilang, (float) $this->baris()->penyebut, (float) $this->baris()->nilai]);

        // Pilihan kosong menghapus isian bulan itu.
        $this->simpan($pj, ['ya_tidak' => '']);
        $this->assertNull($this->baris());

        // Selain ya/tidak ditolak.
        $this->simpan($pj, ['ya_tidak' => 'mungkin'])->assertSessionHasErrors('capaian.'.$this->indikator->id.'.ya_tidak');
    }

    public function test_angka_impor_persen_tampil_sebagai_pilihan(): void
    {
        Capaian::create(['indikator_id' => $this->indikator->id, 'bulan' => 3, 'nilai' => 100, 'status' => 'terkirim']);
        $pj = $this->buatAkun(['pj_program']);
        $this->indikator->pj()->attach($pj->pegawai_id);

        $this->actingAs($pj)->get(route('capaian.index', ['bulan' => 3]))
            ->assertOk()
            ->assertSee('<option value="ya" selected>', false);
    }

    public function test_tim_mutu_mengatur_ya_tidak_lewat_form_dan_templat(): void
    {
        $mutu = $this->buatAkun(['tim_mutu']);
        $lain = $this->indikator('MUT-YT-02');

        $isi = [
            'tahun' => 2026, 'kode' => 'MUT-YT-02', 'nama' => 'Indikator MUT-YT-02',
            'tipe_input' => 'rasio_bulanan', 'satuan' => '%', 'target' => '100',
            'operator' => '>=', 'sifat' => 'bulanan', 'label' => ['MUTU'], 'aktif' => '1', 'ya_tidak' => '1',
        ];
        $this->actingAs($mutu)->put(route('indikator.update', $lain), $isi)->assertSessionHasNoErrors();
        $this->assertTrue($lain->fresh()->ya_tidak);

        // Bukan indikator rasio: Ya/Tidak tidak berlaku.
        $this->actingAs($mutu)->put(route('indikator.update', $lain), ['tipe_input' => 'kumulatif_sasaran'] + $isi)->assertSessionHasNoErrors();
        $this->assertFalse($lain->fresh()->ya_tidak);

        // Templat penyebut dengan kolom "Ya/Tidak".
        $this->indikator->update(['ya_tidak' => false]);
        $lain->update(['tipe_input' => 'rasio_bulanan']);
        $this->artisan('ekinerja:impor-penyebut', ['berkas' => base_path('tests/Fixtures/impor_ya_tidak.xlsx')])->assertSuccessful();
        $this->assertTrue($this->indikator->fresh()->ya_tidak);
        $this->assertFalse($lain->fresh()->ya_tidak);
    }
}
