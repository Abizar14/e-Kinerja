<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Beranda menampilkan tugas yang berbeda untuk tiap peran. */
class TugasBerandaTest extends TestCase
{
    use RefreshDatabase;

    private Indikator $indikator;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
        Carbon::setTestNow('2026-12-03 10:00:00'); // bulan lapor: November

        $this->indikator = Indikator::create([
            'tahun' => 2026, 'kode' => 'MUT-UJI-01', 'nama' => 'Kepatuhan uji',
            'tipe_input' => 'rasio_bulanan', 'satuan' => '%', 'target' => 80,
            'operator' => '>=', 'status' => 'ditetapkan', 'aktif' => true,
        ]);
        $this->indikator->aturLabel(['MUTU']);

        Indikator::create([
            'tahun' => 2026, 'kode' => 'MUT-UJI-02', 'nama' => 'Usulan baru',
            'tipe_input' => 'rasio_bulanan', 'satuan' => '%', 'target' => 90,
            'operator' => '>=', 'status' => 'diusulkan', 'aktif' => true,
        ])->aturLabel(['MUTU']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_kapus_melihat_indikator_yang_menunggu_penetapan(): void
    {
        $this->actingAs($this->buatAkun(['kapus']))->get(route('beranda'))
            ->assertOk()
            ->assertSee('Tugas Anda sebagai Kepala Puskesmas')
            ->assertSee('menunggu penetapan Anda')
            ->assertSee('Tetapkan indikator')
            ->assertDontSee('menunggu verifikasi');
    }

    public function test_tim_mutu_melihat_angka_yang_menunggu_verifikasi(): void
    {
        Capaian::create([
            'indikator_id' => $this->indikator->id, 'bulan' => 11,
            'pembilang' => 9, 'penyebut' => 10, 'nilai' => 90, 'status' => 'terkirim',
        ]);

        $this->actingAs($this->buatAkun(['tim_mutu']))->get(route('beranda'))
            ->assertOk()
            ->assertSee('angka bulan November sudah dikirim PJ dan menunggu verifikasi')
            ->assertDontSee('menunggu penetapan Anda');
    }

    public function test_pj_melihat_indikator_miliknya_yang_belum_diisi(): void
    {
        $pj = $this->buatAkun(['pj_program']);
        $this->indikator->pj()->sync([$pj->pegawai_id]);

        $this->actingAs($pj)->get(route('beranda'))
            ->assertOk()
            ->assertSee('dari 1 indikator Anda belum diisi untuk bulan November')
            ->assertSee('Batas pengisian: 5 Desember 2026');
    }

    public function test_kapus_dan_dinkes_melihat_semua_capaian_tanpa_bisa_mengisi(): void
    {
        foreach (['kapus', 'dinkes'] as $peran) {
            $this->actingAs($this->buatAkun([$peran]))
                ->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 11]))
                ->assertOk()
                ->assertSee('Akun Anda hanya untuk melihat')
                ->assertSee('MUT-UJI-01')
                ->assertDontSee('name="capaian[', false);
        }
    }
}
