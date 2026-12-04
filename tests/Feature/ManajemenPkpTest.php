<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use App\Support\RekapPkp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PKP Klaster 1: impor skor manajemen 0/4/7/10, rekap, dan isian skor. */
class ManajemenPkpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
    }

    private function impor(): void
    {
        $this->artisan('ekinerja:impor-pkp', ['berkas' => base_path('tests/Fixtures/impor_manajemen.xlsx')])
            ->expectsOutputToContain('Terbaca 4 variabel manajemen dari lembar Klaster 1.')
            ->expectsOutputToContain('judul kelompok variabel kosong')
            ->assertSuccessful();
    }

    private function variabel(string $nama): Indikator
    {
        return Indikator::query()->where('tahun', 2026)->where('nama', $nama)->firstOrFail();
    }

    public function test_impor_lembar_klaster_1(): void
    {
        $this->impor();

        $rencana = $this->variabel('Dokumen rencana fiktif');
        $this->assertSame('PKP-K1-01', $rencana->kode);
        $this->assertSame('skor', $rencana->tipe_input);
        $this->assertSame('K1', $rencana->kelompok->kode);
        $this->assertSame(['PKP'], $rencana->daftarLabel());
        $this->assertSame(['K1', 'Manajemen Contoh'], $rencana->pkp_jalur);
        $this->assertSame([0 => 'Tidak ada', 4 => 'Ada sebagian', 7 => 'Ada, belum dibahas', 10 => 'Ada lengkap'], $rencana->pilihanSkor());
        $this->assertSame([4.0, 7.0, 10.0], Capaian::where('indikator_id', $rencana->id)->orderBy('bulan')->pluck('nilai')->map(fn ($n) => (float) $n)->all());

        // Tingkat yang kosong di Excel tidak ditawarkan; "✓" dilewati.
        $rapat = $this->variabel('Rapat bulanan fiktif');
        $this->assertSame([0, 10], array_keys($rapat->pilihanSkor()));
        $this->assertSame(1, Capaian::where('indikator_id', $rapat->id)->count());

        // Judul kelompok kosong diberi nama sementara; subjudul ikut di jalur.
        $this->assertSame(['K1', 'Kelompok 2 (judul kosong di Excel)'], $this->variabel('Variabel tanpa judul kelompok')->pkp_jalur);
        $sub = $this->variabel('Variabel sub fiktif');
        $this->assertSame(['K1', 'Manajemen Lain', 'Sub contoh'], $sub->pkp_jalur);
        $this->assertSame(0, Capaian::where('indikator_id', $sub->id)->count());

        // Impor ulang tidak menggandakan.
        $this->impor();
        $this->assertSame(4, Indikator::query()->where('kode', 'like', 'PKP-K1-%')->count());
    }

    public function test_rekap_klaster_1_dan_kategori(): void
    {
        $this->impor();

        $rekap = RekapPkp::manajemen(2026);
        // Kelompok 1: rata-rata skor terakhir (10 + 10) / 2 = 10; kelompok 2: 0;
        // kelompok 3 belum dinilai. Klaster 1 = (10 + 0) / 2 = 5.
        $this->assertSame(10.0, $rekap['kelompok'][0]['nilai']);
        $this->assertSame(0.0, $rekap['kelompok'][1]['nilai']);
        $this->assertNull($rekap['kelompok'][2]['nilai']);
        $this->assertSame(5.0, $rekap['nilai']);
        $this->assertSame('kurang', $rekap['kategori']);
        $this->assertSame(3, $rekap['dinilai']);
        $this->assertSame(4, $rekap['jumlah']);

        // Sampai Februari: skor rencana = 7.
        $this->assertSame(8.5, RekapPkp::manajemen(2026, 2)['kelompok'][0]['nilai']);

        $this->assertSame('baik', RekapPkp::kategoriManajemen(8.6));
        $this->assertSame('cukup', RekapPkp::kategoriManajemen(8.5));
        $this->assertSame('cukup', RekapPkp::kategoriManajemen(5.5));
        $this->assertSame('kurang', RekapPkp::kategoriManajemen(5.4));

        // Skor tidak ikut rekap cakupan Klaster 2-5.
        $this->assertSame(0, RekapPkp::susun(2026)['jumlah']);

        $this->actingAs($this->buatAkun(['dinkes']))->get(route('rekap.pkp', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Klaster 1 - Manajemen')
            ->assertSee('Dokumen rencana fiktif')
            ->assertSee('Ada lengkap');

        // Ekspor Excel PKP memuat lembar Klaster 1.
        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new \App\Support\EksporRekap(2026))->buat('pkp')->simpan($jalur);
        $baca = new \App\Support\BacaXlsx($jalur);
        $this->assertContains('Klaster 1 - Manajemen', $baca->namaSheet());
        $teks = collect($baca->isiSheet('Klaster 1 - Manajemen'))->flatten()->implode(' | ');
        $this->assertStringContainsString('Dokumen rencana fiktif (PKP-K1-01)', $teks);
        @unlink($jalur);
    }

    public function test_pj_mengisi_skor_dan_skor_di_luar_skala_ditolak(): void
    {
        $this->impor();
        $rapat = $this->variabel('Rapat bulanan fiktif');
        $pj = $this->buatAkun(['pj_program']);
        $rapat->pj()->attach($pj->pegawai_id);

        $bulan = \App\Policies\CapaianPolicy::bulanLapor(2026);

        $this->actingAs($pj)->get(route('capaian.index', ['bulan' => $bulan]))
            ->assertOk()
            ->assertSee('10 – Ya', false);

        // 7 tidak ada di skala variabel ini (hanya 0 dan 10).
        $this->actingAs($pj)->post(route('capaian.simpan'), [
            'tahun' => 2026, 'bulan' => $bulan,
            'capaian' => [$rapat->id => ['nilai' => '7']],
        ])->assertSessionHas('peringatan', fn ($p) => str_contains($p, 'skor harus salah satu dari 0/10'));
        $this->assertNull(Capaian::where('indikator_id', $rapat->id)->where('bulan', $bulan)->value('nilai'));

        $this->actingAs($pj)->post(route('capaian.simpan'), [
            'tahun' => 2026, 'bulan' => $bulan,
            'capaian' => [$rapat->id => ['nilai' => '10', 'analisa' => 'Notulen rapat fiktif']],
        ]);
        $this->assertSame(10.0, (float) Capaian::where('indikator_id', $rapat->id)->where('bulan', $bulan)->value('nilai'));
    }
}
