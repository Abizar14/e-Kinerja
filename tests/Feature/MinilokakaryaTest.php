<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Minilokakarya;
use App\Models\Setting;
use App\Support\RingkasanBulan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bahan minilokakarya bulanan: ringkasan, indikator merah, belum diisi, catatan rapat. */
class MinilokakaryaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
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

    private function isi(Indikator $indikator, int $bulan, float $pembilang, ?float $penyebut = null, array $lain = []): void
    {
        $c = new Capaian(['indikator_id' => $indikator->id, 'bulan' => $bulan]);
        $c->pembilang = $pembilang;
        $c->penyebut = $penyebut;
        $c->hitungNilai($indikator);
        $c->fill($lain);
        $c->status = 'terkirim';
        $c->save();
    }

    public function test_ringkasan_spm_mutu_dan_belum_diisi(): void
    {
        // SPM kumulatif: 3 bulan x 10 dari sasaran 120 = 25%, pembanding Maret = 25%.
        $spm = $this->indikator('SPM-01', 'SPM', ['tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang', 'sasaran_riil' => 120]);
        foreach ([1, 2, 3] as $b) {
            $this->isi($spm, $b, 10);
        }

        // Mutu merah dengan analisa, mutu tercapai, dan mutu belum diisi.
        $merah = $this->indikator('MUT-K2-01', 'MUTU');
        $this->isi($merah, 3, 5, 10, ['analisa' => 'Petugas cuti', 'rtl' => 'Jadwal ulang']);
        $hijau = $this->indikator('MUT-K2-02', 'MUTU');
        $this->isi($hijau, 3, 10, 10);
        $kosong = $this->indikator('MUT-K2-03', 'MUTU');
        $pj = $this->buatAkun(['pj_program'], [], ['nama' => 'Petugas Fiktif']);
        $kosong->pj()->attach($pj->pegawai_id);

        $r = new RingkasanBulan(2026, 3);

        $barisSpm = $r->spm()['baris'][0];
        $this->assertSame(30.0, $barisSpm['kumulatif']);
        $this->assertSame(25.0, $barisSpm['persen']);
        $this->assertSame(25.0, $barisSpm['target_banding']);
        $this->assertSame('tercapai', $barisSpm['status']);

        $mutu = $r->mutu();
        $this->assertSame(['kurang' => 1, 'tercapai' => 1, 'belum' => 1], $mutu['hitung']);

        $daftarMerah = RingkasanBulan::merah($r->spm(), $mutu);
        $this->assertCount(1, $daftarMerah);
        $this->assertSame('Petugas cuti', $daftarMerah[0]['analisa']);

        $belum = $r->belumDiisi();
        $this->assertSame(['MUT-K2-03'], $belum['daftar']->pluck('kode')->all());
        $this->assertSame(['Petugas Fiktif'], $belum['per_pj']->keys()->all());
    }

    public function test_halaman_tampil_dan_pj_tidak_boleh_mengisi_catatan(): void
    {
        $merah = $this->indikator('MUT-K2-01', 'MUTU');
        $this->isi($merah, 3, 5, 10, ['analisa' => 'Petugas cuti']);

        $pj = $this->buatAkun(['pj_program']);

        $this->actingAs($pj)->get(route('minilokakarya.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertSee('Bahan minilokakarya bulanan')
            ->assertSee('Indikator di bawah target (1)')
            ->assertSee('Petugas cuti')
            ->assertSee('Belum diisi')
            ->assertDontSee('Simpan catatan');

        $this->actingAs($pj)->post(route('minilokakarya.simpan'), ['tahun' => 2026, 'bulan' => 3, 'notulen' => 'x'])
            ->assertForbidden();
        $this->assertSame(0, Minilokakarya::count());
    }

    public function test_tim_mutu_menyimpan_catatan_rapat(): void
    {
        $mutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($mutu)->get(route('minilokakarya.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertSee('Simpan catatan');

        $this->actingAs($mutu)->post(route('minilokakarya.simpan'), [
            'tahun' => 2026,
            'bulan' => 3,
            'tanggal_rapat' => '2026-04-07',
            'tempat' => 'Aula',
            'notulen' => 'Pembahasan indikator merah.',
            'kesepakatan' => 'Sweeping posyandu minggu depan.',
        ])->assertRedirect(route('minilokakarya.index', ['tahun' => 2026, 'bulan' => 3]).'#catatan');

        $catatan = Minilokakarya::firstOrFail();
        $this->assertSame('Aula', $catatan->tempat);
        $this->assertSame($mutu->id, $catatan->diubah_oleh);

        // Simpan ulang bulan yang sama memperbarui, bukan menambah baris.
        $this->actingAs($mutu)->post(route('minilokakarya.simpan'), ['tahun' => 2026, 'bulan' => 3, 'tempat' => 'Ruang rapat']);
        $this->assertSame(1, Minilokakarya::count());
        $this->assertSame('Ruang rapat', $catatan->fresh()->tempat);

        $this->actingAs($this->buatAkun(['dinkes']))
            ->get(route('minilokakarya.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertSee('Ruang rapat')
            ->assertDontSee('Simpan catatan');
    }
}
