<?php

namespace Tests\Feature;

use App\Models\BuktiCapaian;
use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Setting;
use App\Policies\CapaianPolicy;
use App\Support\RekapPkp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Unggah bukti capaian, isian Penilaian PKP di form indikator, dan pencarian per program. */
class BuktiDanPenilaianPkpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
        Storage::fake('local');
    }

    private function indikator(string $kode, array $atribut = [], array $label = ['MUTU']): Indikator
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
        $indikator->aturLabel($label);

        return $indikator;
    }

    // ------------------------------------------------------------------
    // Bukti
    // ------------------------------------------------------------------

    public function test_pj_mengunggah_mengunduh_dan_menghapus_bukti(): void
    {
        $indikator = $this->indikator('MUT-UJI-01');
        $pj = $this->buatAkun(['pj_program']);
        $indikator->pj()->attach($pj->pegawai_id);
        $bulan = CapaianPolicy::bulanLapor(2026);

        $this->actingAs($pj)->get(route('capaian.index', ['bulan' => $bulan]))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="capaian['.$indikator->id.'][bukti][]"', false);

        // Bukti tersimpan walau angka belum diisi.
        $this->actingAs($pj)->post(route('capaian.simpan'), [
            'tahun' => 2026, 'bulan' => $bulan,
            'capaian' => [$indikator->id => [
                'bukti' => [UploadedFile::fake()->create('notulen rapat.pdf', 120, 'application/pdf')],
            ]],
        ])->assertSessionHas('pesan', fn ($p) => str_contains($p, '1 berkas bukti diunggah'));

        $bukti = BuktiCapaian::sole();
        $this->assertSame('notulen rapat.pdf', $bukti->nama_asli);
        $this->assertSame($bulan, $bukti->bulan);
        Storage::disk('local')->assertExists($bukti->jalur);
        $this->assertStringStartsWith('bukti/2026/'.$indikator->id.'/', $bukti->jalur);

        $this->actingAs($pj)->get(route('capaian.index', ['bulan' => $bulan]))->assertSee('notulen rapat.pdf');

        // Dinkes boleh melihat dan mengunduh.
        $this->actingAs($this->buatAkun(['dinkes']))->get(route('bukti.unduh', $bukti))
            ->assertOk()
            ->assertDownload('notulen rapat.pdf');

        // Hapus lewat centang "hapus" lalu Simpan; berkasnya ikut hilang.
        $this->actingAs($pj)->post(route('capaian.simpan'), [
            'tahun' => 2026, 'bulan' => $bulan,
            'capaian' => [$indikator->id => ['hapus_bukti' => [$bukti->id]]],
        ])->assertSessionHas('pesan', fn ($p) => str_contains($p, '1 berkas bukti dihapus'));
        $this->assertSame(0, BuktiCapaian::count());
        Storage::disk('local')->assertMissing($bukti->jalur);
    }

    public function test_bukti_ditolak_bila_jenis_salah_terlalu_besar_atau_bukan_pj(): void
    {
        $indikator = $this->indikator('MUT-UJI-01');
        $pj = $this->buatAkun(['pj_program']);
        $indikator->pj()->attach($pj->pegawai_id);
        $bulan = CapaianPolicy::bulanLapor(2026);
        $kirim = fn ($akun, $berkas) => $this->actingAs($akun)->post(route('capaian.simpan'), [
            'tahun' => 2026, 'bulan' => $bulan,
            'capaian' => [$indikator->id => ['bukti' => [$berkas]]],
        ]);

        $kirim($pj, UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'))
            ->assertSessionHasErrors('capaian.'.$indikator->id.'.bukti.0');
        $kirim($pj, UploadedFile::fake()->create('besar.pdf', BuktiCapaian::maksKb() + 1, 'application/pdf'))
            ->assertSessionHasErrors('capaian.'.$indikator->id.'.bukti.0');

        // PJ lain tidak boleh mengunggah ke indikator ini.
        $kirim($this->buatAkun(['pj_program']), UploadedFile::fake()->image('foto.jpg'))
            ->assertSessionHas('peringatan');
        $this->assertSame(0, BuktiCapaian::count());

        // Angka terverifikasi (terkunci): bukti juga tidak bisa ditambah.
        Capaian::create(['indikator_id' => $indikator->id, 'bulan' => $bulan, 'pembilang' => 1, 'penyebut' => 1, 'nilai' => 100, 'status' => 'terverifikasi']);
        $kirim($pj, UploadedFile::fake()->image('foto.jpg'));
        $this->assertSame(0, BuktiCapaian::count());
    }

    public function test_batas_jumlah_bukti_per_bulan(): void
    {
        $indikator = $this->indikator('MUT-UJI-01');
        $pj = $this->buatAkun(['pj_program']);
        $indikator->pj()->attach($pj->pegawai_id);
        $bulan = CapaianPolicy::bulanLapor(2026);

        for ($i = 0; $i < BuktiCapaian::MAKS_PER_BULAN - 1; $i++) {
            BuktiCapaian::create(['indikator_id' => $indikator->id, 'bulan' => $bulan, 'nama_asli' => "lama{$i}.pdf", 'jalur' => "bukti/x/{$i}.pdf", 'ukuran' => 10]);
        }

        $this->actingAs($pj)->post(route('capaian.simpan'), [
            'tahun' => 2026, 'bulan' => $bulan,
            'capaian' => [$indikator->id => ['bukti' => [
                UploadedFile::fake()->create('a.pdf', 5, 'application/pdf'),
                UploadedFile::fake()->create('b.pdf', 5, 'application/pdf'),
            ]]],
        ])->assertSessionHas('peringatan', fn ($p) => str_contains($p, 'MUT-UJI-01'));

        $this->assertSame(BuktiCapaian::MAKS_PER_BULAN, BuktiCapaian::count());
    }

    // ------------------------------------------------------------------
    // Penilaian PKP di form indikator
    // ------------------------------------------------------------------

    private function formPkp(Indikator $indikator, array $ubah = []): array
    {
        return array_merge([
            'tahun' => 2026, 'kode' => $indikator->kode, 'nama' => $indikator->nama,
            'kelompok_id' => $indikator->kelompok_id,
            'tipe_input' => $indikator->tipe_input, 'satuan' => $indikator->satuan,
            'target' => '100', 'operator' => '>=', 'sifat' => 'bulanan',
            'label' => $indikator->daftarLabel(), 'aktif' => '1',
        ], $ubah);
    }

    public function test_tim_mutu_mengisi_sasaran_dan_letak_pkp_lewat_form(): void
    {
        $indikator = $this->indikator('PKP-K2-01', [
            'nama' => 'Kunjungan fiktif',
            'kelompok_id' => Kelompok::where('kode', 'K2')->value('id'),
            'tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang',
            'pkp_jalur' => ['K2', 'Program Fiktif'],
        ], ['PKP']);
        Capaian::create(['indikator_id' => $indikator->id, 'bulan' => 1, 'pembilang' => 30, 'status' => 'terkirim']);

        $this->assertSame('Sasaran belum diisi.', RekapPkp::indikator($indikator->fresh())['alasan']);

        $mutu = $this->buatAkun(['tim_mutu']);
        $this->actingAs($mutu)->get(route('indikator.edit', $indikator))
            ->assertOk()
            ->assertSee('Penilaian PKP')
            ->assertSee('value="K2 &gt; Program Fiktif"', false);

        $this->actingAs($mutu)->put(route('indikator.update', $indikator), $this->formPkp($indikator, [
            'pkp_jalur_teks' => 'k2 > Program Fiktif > Sub Fiktif',
            'pkp_sasaran' => '1.200',
            'pkp_target' => '80',
            'pkp_target_abs' => '',
            'pkp_hitung' => 'jumlah',
        ]))->assertSessionHasNoErrors();

        $indikator->refresh();
        $this->assertSame(['K2', 'Program Fiktif', 'Sub Fiktif'], $indikator->pkp_jalur);
        $this->assertSame(1200.0, (float) $indikator->pkp_sasaran);
        $this->assertSame(80.0, (float) $indikator->pkp_target);
        $this->assertNull($indikator->pkp_target_abs);

        // T = 1.200 × 80% = 960; H = 30; cakupan 3,13%.
        $baris = RekapPkp::indikator($indikator);
        $this->assertSame(960.0, $baris['target_abs']);
        $this->assertSame(3.13, $baris['cakupan']);

        // Kode klaster salah ditolak.
        $this->actingAs($mutu)->put(route('indikator.update', $indikator), $this->formPkp($indikator, ['pkp_jalur_teks' => 'Klaster 2 > Program']))
            ->assertSessionHasErrors('pkp_jalur_teks');
        $this->actingAs($mutu)->put(route('indikator.update', $indikator), $this->formPkp($indikator, ['pkp_sasaran' => 'seribu']))
            ->assertSessionHasErrors('pkp_sasaran');

        // Formulir tanpa isian PKP tidak menghapus data PKP.
        $this->actingAs($mutu)->put(route('indikator.update', $indikator), $this->formPkp($indikator))->assertSessionHasNoErrors();
        $indikator->refresh();
        $this->assertSame(['K2', 'Program Fiktif', 'Sub Fiktif'], $indikator->pkp_jalur);
        $this->assertSame(1200.0, (float) $indikator->pkp_sasaran);
    }

    public function test_rekap_pkp_memberi_label_angka_dari_spm_dan_tautan_lengkapi(): void
    {
        $this->indikator('SPM-01', [
            'kelompok_id' => Kelompok::where('kode', 'K2')->value('id'),
            'tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang', 'sasaran_riil' => 100,
            'pkp_jalur' => ['K2', 'Program Fiktif'],
        ], ['SPM', 'PKP']);
        $tanpa = $this->indikator('PKP-K2-02', [
            'tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang', 'pkp_jalur' => ['K2', 'Program Fiktif'],
        ], ['PKP']);

        $this->actingAs($this->buatAkun(['tim_mutu']))->get(route('rekap.pkp', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('angka dari SPM')
            ->assertSee(route('indikator.edit', $tanpa));

        $this->actingAs($this->buatAkun(['dinkes']))->get(route('rekap.pkp', ['tahun' => 2026]))
            ->assertOk()
            ->assertDontSee(route('indikator.edit', $tanpa));
    }

    public function test_cari_indikator_menurut_program_pkp(): void
    {
        $this->indikator('PKP-K2-01', ['nama' => 'Kunjungan fiktif', 'pkp_jalur' => ['K2', 'Kesehatan Ibu Fiktif']], ['PKP']);
        $this->indikator('PKP-K4-01', ['nama' => 'Penemuan fiktif', 'pkp_jalur' => ['K4', 'Penyakit Fiktif']], ['PKP']);

        $this->actingAs($this->buatAkun(['tim_mutu']))->get(route('indikator.index', ['tahun' => 2026, 'cari' => 'ibu fiktif']))
            ->assertOk()
            ->assertSee('PKP-K2-01')
            ->assertDontSee('PKP-K4-01');
    }
}
