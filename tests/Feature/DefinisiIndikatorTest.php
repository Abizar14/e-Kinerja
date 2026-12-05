<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Setting;
use App\Policies\CapaianPolicy;
use App\Support\TulisXlsx;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Definisi operasional dan cara hitung: impor dari Excel PKP dan tampil di halaman isian. */
class DefinisiIndikatorTest extends TestCase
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

    private function indikator(string $kode, string $nama, string $kelompok, array $atribut = [], array $label = ['MUTU']): Indikator
    {
        $indikator = Indikator::create($atribut + [
            'tahun' => 2026,
            'kode' => $kode,
            'nama' => $nama,
            'kelompok_id' => Kelompok::where('kode', $kelompok)->value('id'),
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => 100,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $indikator->aturLabel($label);

        return $indikator;
    }

    /** Excel PKP fiktif yang hanya berisi lembar Mutu. */
    private function excelMutu(): string
    {
        $x = new TulisXlsx;
        $x->lembar('Mutu');
        $x->baris(['PENGHITUNGAN PENILAIAN MUTU FIKTIF']);
        $x->baris([]);
        $x->baris(['No', 'JENIS KEGIATAN', 'Definisi Operasional', 'Pembilang', 'Penyebut', 'Satuan', 'Sasaran']);
        $x->baris([null, null, null, null, null, null, null, 'Abs', '%']);
        $x->baris([1, 2, 3, 4, 5, 6, 7]);
        $x->baris(['I', 'SASARAN KESELAMATAN PASIEN']);
        $x->baris([null, '1. Kepatuhan Cuci Tangan Fiktif']);
        $x->baris([null, 'Kepatuhan petugas melakukan cuci tangan fiktif', 'Definisi cuci tangan fiktif', 'Jumlah tindakan cuci tangan', 'Jumlah peluang cuci tangan', 'org']);
        $x->baris([null, '2. Keamanan alat fiktif']);
        // Nama kosong: memakai subjudul di atasnya.
        $x->baris([null, '   ', 'Definisi alat fiktif', 'Jumlah alat diberi label', 'Jumlah seluruh alat', 'item']);
        $x->baris(['II', 'PPI']);
        $x->baris(['a', 'Kewaspadaan standar']);
        $x->baris([null, 'Pemantauan sterilisasi alat fiktif', 'Definisi sterilisasi fiktif', 'Jumlah alat steril', 'Jumlah alat diperiksa', 'alat']);
        $x->baris([null, 'Total nilai kinerja Mutu Pelayanan (I - II)']);
        $x->baris([null, 'Kegiatan sesudah total', 'Tidak dibaca', 'x', 'y']);

        $jalur = tempnam(sys_get_temp_dir(), 'mutu').'.xlsx';
        $x->simpan($jalur);

        return $this->berkas[] = $jalur;
    }

    public function test_impor_pkp_melengkapi_definisi_indikator_mutu_yang_mirip(): void
    {
        $tangan = $this->indikator('MUT-KP-01', 'Kepatuhan cuci tangan fiktif', 'KP');
        $alat = $this->indikator('MUT-KP-02', 'Keamanan alat fiktif', 'KP', ['pembilang_ket' => 'Sudah diisi Tim Mutu']);
        $lain = $this->indikator('MUT-K3-01', 'Senam lansia fiktif setiap minggu', 'K3');

        $this->artisan('ekinerja:impor-pkp', ['berkas' => $this->excelMutu(), '--coba' => true])
            ->expectsOutputToContain('Terbaca 3 kegiatan berdefinisi dari lembar Mutu.')
            ->expectsOutputToContain('Mode coba')
            ->assertSuccessful();
        $this->assertNull($tangan->fresh()->definisi);

        $this->artisan('ekinerja:impor-pkp', ['berkas' => $this->excelMutu()])
            ->expectsOutputToContain('definisi/cara hitung 2 indikator mutu dilengkapi')
            ->assertSuccessful();

        $tangan->refresh();
        $this->assertSame('Definisi cuci tangan fiktif', $tangan->definisi);
        $this->assertSame('Jumlah tindakan cuci tangan', $tangan->pembilang_ket);
        $this->assertSame('Jumlah peluang cuci tangan', $tangan->penyebut_ket);

        // Kolom yang sudah terisi tidak ditimpa; yang kosong dilengkapi.
        $alat->refresh();
        $this->assertSame('Sudah diisi Tim Mutu', $alat->pembilang_ket);
        $this->assertSame('Definisi alat fiktif', $alat->definisi);
        $this->assertSame('Jumlah seluruh alat', $alat->penyebut_ket);

        // Nama tidak mirip: tidak diisi.
        $this->assertNull($lain->fresh()->definisi);
    }

    public function test_impor_pkp_melengkapi_definisi_indikator_spm_yang_ditautkan(): void
    {
        $spm = $this->indikator('SPM-08', 'Indikator SPM-08', 'K3', [
            'tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang', 'sasaran_riil' => 120,
            'pembilang_ket' => 'Jumlah penderita dilayani',
        ], ['SPM']);

        $this->artisan('ekinerja:impor-pkp', ['berkas' => base_path('tests/Fixtures/impor_pkp.xlsx')])->assertSuccessful();

        $spm->refresh();
        $this->assertContains('PKP', $spm->daftarLabel());
        $this->assertSame('Definisi Hipertensi (SPM 8) terlayani', $spm->definisi);
        $this->assertSame('Jumlah penderita dilayani', $spm->pembilang_ket);
        $this->assertSame('Jumlah sasaran', $spm->penyebut_ket);
    }

    public function test_halaman_isian_menampilkan_definisi_dan_cara_hitung(): void
    {
        $lengkap = $this->indikator('MUT-KP-01', 'Kepatuhan cuci tangan fiktif', 'KP', [
            'definisi' => 'Definisi cuci tangan fiktif',
            'pembilang_ket' => 'Jumlah tindakan cuci tangan',
            'penyebut_ket' => 'Jumlah peluang cuci tangan',
        ]);
        $kosong = $this->indikator('MUT-KP-02', 'Indikator tanpa definisi', 'KP');
        $pj = $this->buatAkun(['pj_program']);
        $lengkap->pj()->attach($pj->pegawai_id);
        $kosong->pj()->attach($pj->pegawai_id);

        $bulan = CapaianPolicy::bulanLapor(2026);

        $this->actingAs($pj)->get(route('capaian.index', ['bulan' => $bulan]))
            ->assertOk()
            ->assertSee('Definisi &amp; cara hitung', false)
            ->assertSee('Definisi cuci tangan fiktif')
            ->assertSee('Jumlah peluang cuci tangan')
            ->assertSee('pembilang &divide; penyebut × 100%', false)
            ->assertSee('Minta Tim Mutu melengkapinya.')
            ->assertDontSee(route('indikator.edit', $kosong));

        $this->actingAs($this->buatAkun(['tim_mutu']))->get(route('rekap.mutu', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Definisi cuci tangan fiktif')
            ->assertSee(route('indikator.edit', $kosong));
    }

    public function test_templat_penyebut_mengisi_definisi_untuk_semua_tipe(): void
    {
        $rasio = $this->indikator('MUT-KP-01', 'Indikator rasio fiktif', 'KP');
        $jumlah = $this->indikator('MUT-KP-02', 'Indikator kumulatif fiktif', 'KP', ['tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang']);

        $x = new TulisXlsx;
        $x->lembar('Penyebut');
        $x->baris(['Kode', 'Indikator', 'Keterangan pembilang', 'Penyebut tetap (angka per bulan)', 'Keterangan penyebut', 'Definisi operasional']);
        $x->baris(['MUT-KP-01', 'Indikator rasio fiktif', null, null, null, 'Definisi rasio fiktif']);
        $x->baris(['MUT-KP-02', 'Indikator kumulatif fiktif', 'Jumlah orang dilayani', null, null, 'Definisi kumulatif fiktif']);
        $jalur = $this->berkas[] = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        $x->simpan($jalur);

        $this->artisan('ekinerja:impor-penyebut', ['berkas' => $jalur])
            ->expectsOutputToContain('2 indikator diperbarui')
            ->assertSuccessful();

        $this->assertSame('Definisi rasio fiktif', $rasio->fresh()->definisi);
        $this->assertSame('Definisi kumulatif fiktif', $jumlah->fresh()->definisi);
        $this->assertSame('Jumlah orang dilayani', $jumlah->fresh()->pembilang_ket);
    }
}
