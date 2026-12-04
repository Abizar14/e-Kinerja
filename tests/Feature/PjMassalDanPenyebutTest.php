<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Pegawai;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** PJ untuk banyak indikator sekaligus, penyebut di halaman isian, dan impor penyebut mutu. */
class PjMassalDanPenyebutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
        Carbon::setTestNow('2026-04-02 10:00:00');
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
            'target' => 80,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $indikator->aturLabel(['PKP']);

        return $indikator;
    }

    public function test_tim_mutu_menetapkan_pj_untuk_banyak_indikator(): void
    {
        $a = $this->indikator('PKP-K2-01');
        $b = $this->indikator('PKP-K2-02');
        $c = $this->indikator('PKP-K2-03');
        $lama = Pegawai::create(['nama' => 'Pegawai Lama', 'aktif' => true]);
        $baru = Pegawai::create(['nama' => 'Pegawai Baru', 'aktif' => true]);
        $b->pj()->sync([$lama->id]);

        $mutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($mutu)->get(route('indikator.index'))
            ->assertOk()
            ->assertSee('PJ untuk indikator yang dicentang')
            ->assertSee('name="indikator[]"', false);

        $this->actingAs($mutu)->post(route('indikator.pj-massal'), [
            'indikator' => [$a->id, $b->id],
            'pegawai_id' => $baru->id,
            'cara' => 'tambah',
        ])->assertRedirect()->assertSessionHas('pesan');

        $this->assertSame([$baru->id], $a->pj()->pluck('pegawai.id')->all());
        $this->assertEqualsCanonicalizing([$lama->id, $baru->id], $b->pj()->pluck('pegawai.id')->all());
        $this->assertSame([], $c->pj()->pluck('pegawai.id')->all());

        $this->actingAs($mutu)->post(route('indikator.pj-massal'), [
            'indikator' => [$b->id],
            'pegawai_id' => $baru->id,
            'cara' => 'ganti',
        ]);
        $this->assertSame([$baru->id], $b->pj()->pluck('pegawai.id')->all());

        $this->actingAs($mutu)->post(route('indikator.pj-massal'), [
            'indikator' => [$a->id],
            'pegawai_id' => $baru->id,
            'cara' => 'lepas',
        ]);
        $this->assertSame([], $a->pj()->pluck('pegawai.id')->all());
    }

    public function test_pj_program_tidak_boleh_menetapkan_pj_massal(): void
    {
        $a = $this->indikator('PKP-K2-01');
        $pj = $this->buatAkun(['pj_program']);

        $this->actingAs($pj)->get(route('indikator.index'))
            ->assertOk()
            ->assertDontSee('PJ untuk indikator yang dicentang');

        $this->actingAs($pj)->post(route('indikator.pj-massal'), [
            'indikator' => [$a->id],
            'pegawai_id' => $pj->pegawai_id,
            'cara' => 'tambah',
        ])->assertForbidden();
    }

    public function test_isian_kumulatif_menampilkan_sasaran_sebagai_penyebut(): void
    {
        $pj = $this->buatAkun(['pj_program']);
        $a = $this->indikator('PKP-K2-01', [
            'nama' => 'Ibu hamil KEK ditangani',
            'tipe_input' => 'kumulatif_sasaran',
            'satuan' => 'bumil',
            'target' => 50,
            'sasaran_riil' => 483,
            'pkp_jalur' => ['K2', 'Pelayanan Ibu Hamil'],
        ]);
        $b = $this->indikator('PKP-K2-02', [
            'nama' => 'Tanpa sasaran',
            'tipe_input' => 'kumulatif_sasaran',
            'target' => 100,
        ]);
        $a->pj()->sync([$pj->pegawai_id]);
        $b->pj()->sync([$pj->pegawai_id]);

        $this->actingAs($pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertSee('value="483"', false)
            ->assertSee('target PKP 50% = 241,5')
            ->assertSee('Sasaran setahun belum diisi Tim Mutu.');
    }

    public function test_impor_penyebut_dari_templat(): void
    {
        $a = $this->indikator('MUT-UJI-01');
        $b = $this->indikator('MUT-UJI-02', ['penyebut_tetap' => 30]);

        $this->artisan('ekinerja:impor-penyebut', ['berkas' => base_path('tests/Fixtures/impor_penyebut.xlsx')])
            ->expectsOutputToContain('1 indikator diperbarui, 1 baris masih kosong, 1 kode tidak dikenal')
            ->assertSuccessful();

        $a->refresh();
        $this->assertSame(45.0, $a->penyebut_tetap);
        $this->assertSame('Jumlah laporan wajib', $a->penyebut_ket);
        $this->assertSame('Laporan yang tepat waktu', $a->pembilang_ket);
        // Baris kosong di templat tidak menghapus penyebut yang sudah ada.
        $this->assertSame(30.0, $b->fresh()->penyebut_tetap);
    }
}
