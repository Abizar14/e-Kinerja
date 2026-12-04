<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard Beranda: kartu kinerja, filter bulan/klaster, daftar perlu perhatian. */
class DasborBerandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
    }

    private function mutu(string $kode, string $kelompok, float $pembilang, int $bulan = 3): Indikator
    {
        $indikator = Indikator::create([
            'tahun' => 2026,
            'kode' => $kode,
            'nama' => 'Indikator mutu '.$kode,
            'kelompok_id' => Kelompok::where('kode', $kelompok)->value('id'),
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => 100,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $indikator->aturLabel(['MUTU']);

        $c = new Capaian(['indikator_id' => $indikator->id, 'bulan' => $bulan]);
        $c->pembilang = $pembilang;
        $c->penyebut = 10;
        $c->hitungNilai($indikator);
        $c->status = 'terkirim';
        $c->save();

        return $indikator;
    }

    public function test_kartu_kinerja_dan_perlu_perhatian_mengikuti_filter(): void
    {
        $pj = $this->buatAkun(['pj_program']);
        $merahK2 = $this->mutu('MUT-K2-01', 'K2', 4);
        $merahK2->pj()->attach($pj->pegawai_id);
        $this->mutu('MUT-K3-01', 'K3', 3);
        $this->mutu('MUT-K3-02', 'K3', 10);

        $k2 = Kelompok::where('kode', 'K2')->value('id');

        $this->actingAs($pj)->get(route('beranda', ['bulan' => 3]))
            ->assertOk()
            ->assertSee('SPM s.d. Maret')
            ->assertSee('Mutu tercapai Maret')
            ->assertSee('Nilai PKP s.d. Maret')
            ->assertSee('Di bawah target (2)')
            ->assertSee('Indikator mutu MUT-K2-01')
            ->assertSee('Indikator mutu MUT-K3-01')
            ->assertSee('Analisa belum diisi');

        $this->actingAs($pj)->get(route('beranda', ['bulan' => 3, 'klaster' => $k2]))
            ->assertOk()
            ->assertSee('Di bawah target (1)')
            ->assertSee('Indikator mutu MUT-K2-01')
            ->assertDontSee('Indikator mutu MUT-K3-01')
            ->assertSee('Atur ulang');

        // Bulan tidak sah kembali ke bulan yang sedang dilaporkan.
        $this->actingAs($pj)->get(route('beranda', ['bulan' => 99, 'klaster' => 'x']))
            ->assertOk()
            ->assertSee('Bulan yang sedang dilaporkan');
    }
}
