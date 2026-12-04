<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Setting;
use App\Support\RekapPkp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Impor Excel PKP dan rekap cakupan PKP per klaster. */
class PkpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
    }

    private function spm(string $kode, array $bulanan): Indikator
    {
        $indikator = Indikator::create([
            'tahun' => 2026,
            'kode' => $kode,
            'nama' => 'Indikator '.$kode,
            'kelompok_id' => Kelompok::where('kode', 'K2')->value('id'),
            'tipe_input' => 'kumulatif_sasaran',
            'satuan' => 'orang',
            'target' => 100,
            'operator' => '>=',
            'sasaran_riil' => 120,
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $indikator->aturLabel(['SPM']);

        foreach ($bulanan as $i => $angka) {
            $c = new Capaian(['indikator_id' => $indikator->id, 'bulan' => $i + 1]);
            $c->pembilang = $angka;
            $c->hitungNilai($indikator);
            $c->status = 'terkirim';
            $c->save();
        }

        return $indikator;
    }

    private function impor(array $opsi = []): void
    {
        $this->artisan('ekinerja:impor-pkp', ['berkas' => base_path('tests/Fixtures/impor_pkp.xlsx')] + $opsi)
            ->assertSuccessful();
    }

    private function pkp(string $nama): Indikator
    {
        return Indikator::query()->where('tahun', 2026)->where('nama', $nama)->firstOrFail();
    }

    public function test_impor_membaca_lembar_klaster_dan_pengembangan(): void
    {
        $this->spm('SPM-01', [10, 12, 9, 11, 8, 10]);
        $this->spm('SPM-08', [30, 31, 32]);

        $this->impor();

        // 7 baris terbaca, 2 memakai angka SPM, sisanya dibuat sebagai indikator PKP.
        $this->assertSame(5, Indikator::query()->where('kode', 'like', 'PKP-%')->count());

        $kek = $this->pkp('Ibu hamil KEK ditangani');
        $this->assertSame('kumulatif_sasaran', $kek->tipe_input);
        $this->assertSame(100.0, $kek->sasaran_riil);
        $this->assertSame(50.0, $kek->target);
        $this->assertSame(['PKP'], $kek->daftarLabel());
        $this->assertSame('K2', $kek->kelompok->kode);
        $this->assertSame(['K2', 'PELAYANAN KESEHATAN IBU DAN ANAK', 'Pelayanan Ibu Hamil'], $kek->pkp_jalur);
        $this->assertStringContainsString('Lanjutan definisi baris kedua', $kek->definisi);
        $this->assertSame(6, Capaian::where('indikator_id', $kek->id)->count());
        $this->assertSame(6.0, Capaian::where('indikator_id', $kek->id)->where('bulan', 3)->value('pembilang') + 0.0);

        // Rumus Excel SUM/12 dikenali.
        $this->assertSame('rata12', $this->pkp('Sekolah mendapat skrining')->pkp_hitung);

        // Baris persen: "92,5%", 1.0 (=100%), "97 %".
        $laporan = $this->pkp('Kelengkapan laporan');
        $this->assertSame('rasio_bulanan', $laporan->tipe_input);
        $this->assertSame(90.0, $laporan->target);
        $nilai = Capaian::where('indikator_id', $laporan->id)->orderBy('bulan')->pluck('nilai')->map(fn ($n) => (float) $n)->all();
        $this->assertSame([92.5, 100.0, 95.0, 97.0], $nilai);

        // Lembar pengembangan dengan kolom bergeser.
        $ukk = $this->pkp('Pembinaan Pos UKK');
        $this->assertSame('UKMP', $ukk->kelompok->kode);
        $this->assertSame(20.0, $ukk->sasaran_riil);

        // ANC: angka bulanan sama dengan SPM-01, jadi tidak dibuat dua kali.
        $spm1 = Indikator::where('kode', 'SPM-01')->first();
        $this->assertContains('PKP', $spm1->daftarLabel());
        $this->assertSame(80.0, $spm1->pkp_target);
        $this->assertSame(100.0, $spm1->pkp_sasaran);
        $this->assertSame(82.0, $spm1->pkp_target_abs);
        $this->assertSame(0, Indikator::where('nama', 'Cakupan ANC sesuai standar')->count());
        // Angka SPM tidak diubah.
        $this->assertSame(10.0, (float) Capaian::where('indikator_id', $spm1->id)->where('bulan', 1)->value('pembilang'));

        // "Hipertensi (SPM 8)" ditautkan lewat tulisan judulnya.
        $this->assertContains('PKP', Indikator::where('kode', 'SPM-08')->first()->daftarLabel());
    }

    public function test_mode_coba_tidak_menyimpan(): void
    {
        $this->impor(['--coba' => true]);

        $this->assertSame(0, Indikator::query()->where('kode', 'like', 'PKP-%')->count());
    }

    public function test_impor_ulang_tidak_menggandakan_dan_tidak_menimpa_isian_aplikasi(): void
    {
        $this->impor();
        $kek = $this->pkp('Ibu hamil KEK ditangani');

        $baris = Capaian::where('indikator_id', $kek->id)->where('bulan', 1)->first();
        $baris->pembilang = 9;
        $baris->hitungNilai($kek);
        $baris->diisi_oleh = $this->buatAkun(['pj_program'])->id;
        $baris->save();

        $this->impor();

        $this->assertSame(7, Indikator::query()->where('kode', 'like', 'PKP-%')->count());
        $this->assertSame($kek->kode, $this->pkp('Ibu hamil KEK ditangani')->kode);
        $this->assertSame(9.0, (float) $baris->fresh()->pembilang);
    }

    public function test_rekap_menghitung_cakupan_seperti_excel(): void
    {
        $this->spm('SPM-01', [10, 12, 9, 11, 8, 10]);
        $this->impor();

        $rekap = RekapPkp::susun(2026);
        $baris = [];
        $kumpulkan = function (array $simpul) use (&$kumpulkan, &$baris) {
            foreach ($simpul['indikator'] as $b) {
                $baris[$b['indikator']->nama] = $b;
            }
            foreach ($simpul['anak'] as $anak) {
                $kumpulkan($anak);
            }
        };
        foreach ($rekap['klaster'] as $k) {
            $kumpulkan($k);
        }

        // ANC memakai angka SPM-01 (jumlah 60) dan T = 82 dari Excel.
        $anc = $baris['Indikator SPM-01'];
        $this->assertSame(60.0, $anc['hasil']);
        $this->assertSame(82.0, $anc['target_abs']);
        $this->assertEqualsWithDelta(73.17, $anc['cakupan'], 0.01);
        $this->assertSame('kurang', $anc['kategori']);

        // KEK: 30 / (100 x 50%) = 60%.
        $this->assertEqualsWithDelta(60.0, $baris['Ibu hamil KEK ditangani']['cakupan'], 0.01);

        // Skrining sekolah: (8 / 12) / 10 = 6,67%.
        $this->assertEqualsWithDelta(6.67, $baris['Sekolah mendapat skrining']['cakupan'], 0.01);

        // Persen: rata-rata 96,125% / target 90% = 106,8%, dinilai 100.
        $lap = $baris['Kelengkapan laporan'];
        $this->assertEqualsWithDelta(106.81, $lap['cakupan'], 0.01);
        $this->assertSame(100.0, $lap['nilai']);
        $this->assertSame('baik', $lap['kategori']);

        // Tanpa sasaran dan target: tidak ikut dirata-rata.
        $this->assertNull($baris['Angka kematian bayi']['nilai']);

        $k2 = collect($rekap['klaster'])->firstWhere('kode', 'K2');
        $this->assertSame(6, $k2['jumlah']);
        $this->assertSame(5, $k2['dinilai']);
        $this->assertSame('K2', $rekap['klaster'][0]['kode']);
        $this->assertSame('UKMP', $rekap['klaster'][1]['kode']);
    }

    public function test_kategori_mengikuti_excel(): void
    {
        $this->assertSame('baik', RekapPkp::kategori(91.5));
        $this->assertSame('cukup', RekapPkp::kategori(91.0));
        $this->assertSame('cukup', RekapPkp::kategori(81.0));
        $this->assertSame('kurang', RekapPkp::kategori(80.9));
        $this->assertNull(RekapPkp::kategori(null));
    }

    public function test_halaman_rekap_pkp(): void
    {
        $akun = $this->buatAkun(['pj_program']);

        $this->actingAs($akun)->get(route('rekap.pkp'))
            ->assertOk()
            ->assertSee('Belum ada indikator PKP pada tahun ini.');

        $this->spm('SPM-01', [10, 12, 9, 11, 8, 10]);
        $this->impor();

        $this->actingAs($akun)->get(route('rekap.pkp', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Rata-rata semua klaster')
            ->assertSee('Klaster 2 - Ibu dan Anak')
            ->assertSee('UKM Pengembangan')
            ->assertSee('Pelayanan Ibu Hamil')
            ->assertSee('Ibu hamil KEK ditangani')
            ->assertSee('jumlah bulan ÷ 12')
            ->assertSee('Sasaran belum diisi.');

        $this->get(route('beranda'))->assertSee(route('rekap.pkp'), false);
    }
}
