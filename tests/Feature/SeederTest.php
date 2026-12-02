<?php

namespace Tests\Feature;

use App\Models\CapaianAwal;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Lokasi;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use App\Models\Setting;
use Database\Seeders\DataAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tes seeder data awal. */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_kelompok_dan_pengaturan_selalu_terisi(): void
    {
        $this->seedDataUji();

        $this->assertSame(9, Kelompok::query()->count());
        $this->assertSame('klaster', Kelompok::query()->where('kode', 'K2')->value('jenis'));
        $this->assertSame('lintas', Kelompok::query()->where('kode', 'PPI')->value('jenis'));
        $this->assertSame(2026, Setting::tahunAktif());
        $this->assertSame('5', Setting::ambil('batas_input_tanggal'));
    }

    public function test_pegawai_alias_dan_lokasi_terisi_dari_berkas(): void
    {
        $this->seedDataUji();

        $this->assertSame(5, Pegawai::query()->count());
        $this->assertSame(3, Lokasi::query()->count());

        // Berkas uji memuat 11 alias, tetapi "SETIANA" dan "setiana"
        // dianggap satu karena alias_norm tidak membedakan huruf besar/kecil.
        // Begitu pula "Hendra Wijaya" dan "HENDRA WIJAYA".
        $this->assertSame(9, PegawaiAlias::query()->count());

        // Pegawai nomor 1 menjadi Kepala Puskesmas.
        $this->assertSame('Kepala Puskesmas', Pegawai::query()->where('nama', 'Hendra Wijaya')->value('jabatan'));
    }

    public function test_alias_yang_hanya_beda_huruf_besar_kecil_tidak_digandakan(): void
    {
        $this->seedDataUji();

        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['setiana (kutilang)', 'setiana'],
            $setiana->alias->pluck('alias_norm')->all()
        );
    }

    public function test_pembina_posyandu_dicocokkan_dengan_nama_persis(): void
    {
        $this->seedDataUji();

        $merpati = Lokasi::query()->where('nama', 'Posyandu Merpati')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['Ni Ketut Asri Hartini', 'Nadia Rosselini'],
            $merpati->pembina->pluck('nama')->all()
        );

        // Kelurahan ikut terbaca bila ada di berkas.
        $this->assertSame('Sukamaju', $merpati->kelurahan);
    }

    public function test_nama_yang_tidak_cocok_masuk_daftar_perlu_dicek(): void
    {
        $this->seedDataUji();

        $alias = NamaBelumCocok::query()->pluck('alias')->all();

        $this->assertContains('Atul (Camar)', $alias);
        $this->assertContains('Mbak Tini', $alias);

        // Pembina "Atul" yang tidak ada di daftar pegawai juga tercatat.
        $this->assertTrue(
            NamaBelumCocok::query()->where('alias', 'Atul')->where('sumber', 'Daftar pembina posyandu')->exists()
        );

        $this->assertSame(
            DataAwalSeeder::SUMBER_BOK,
            NamaBelumCocok::query()->where('alias', 'Atul (Camar)')->value('sumber')
        );
    }

    public function test_indikator_spm_memakai_kode_kelompok_dan_label_yang_benar(): void
    {
        $this->seedDataUji();

        // Tiga indikator SPM pada dua tahun.
        $this->assertSame(6, Indikator::query()->label('SPM')->count());

        $spm01 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();
        $spm06 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();
        $spm11 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-11'])->firstOrFail();

        $this->assertSame('K2', $spm01->kelompok->kode);
        $this->assertSame('K3', $spm06->kelompok->kode);
        $this->assertSame('K4', $spm11->kelompok->kode);

        $this->assertSame('kumulatif_sasaran', $spm01->tipe_input);
        $this->assertSame('orang', $spm01->satuan);
        $this->assertSame('ditetapkan', $spm01->status);
        $this->assertSame(100.0, $spm01->target);

        // SPM 1 dan 11 juga berlabel PKP, SPM 6 tidak.
        $this->assertEqualsCanonicalizing(['SPM', 'PKP'], $spm01->daftarLabel());
        $this->assertSame(['SPM'], $spm06->daftarLabel());
        $this->assertEqualsCanonicalizing(['SPM', 'PKP'], $spm11->daftarLabel());
    }

    public function test_sasaran_spm_dibaca_dari_angka_gaya_indonesia(): void
    {
        $this->seedDataUji();

        $spm06 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();

        $this->assertSame(19800.0, $spm06->sasaran_riil);
        $this->assertSame(20195.0, $spm06->sasaran_dkk);
    }

    public function test_angka_bulanan_spm_disimpan_untuk_fase_satu(): void
    {
        $this->seedDataUji();

        $spm06 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();

        $this->assertSame(12, $spm06->capaianAwal()->count());
        $this->assertSame(1550.0, $spm06->capaianAwal()->where('bulan', 1)->value('nilai') + 0);
        $this->assertNull($spm06->capaianAwal()->where('bulan', 12)->value('nilai'));
        $this->assertSame(72, CapaianAwal::query()->count());
    }

    public function test_indikator_mutu_memakai_tingkat_mutu_dan_pj_yang_benar(): void
    {
        $this->seedDataUji();

        $this->assertSame(4, Indikator::query()->tahun(2026)->label('MUTU')->count());

        $k1 = Indikator::query()->where('kode', 'MUT-K1-03')->firstOrFail();
        $ppi = Indikator::query()->where('kode', 'MUT-PPI-01')->firstOrFail();

        $this->assertSame('program', $k1->tingkat_mutu);
        $this->assertSame('puskesmas', $ppi->tingkat_mutu);

        $this->assertSame('rasio_bulanan', $k1->tipe_input);
        $this->assertSame('%', $k1->satuan);
        $this->assertSame('ditetapkan', $k1->status);
        $this->assertTrue($k1->profil);

        $this->assertEqualsCanonicalizing(
            ['Ni Ketut Asri Hartini', 'Nadia Rosselini'],
            $k1->pj->pluck('nama')->all()
        );

        $this->assertStringContainsString('Diimpor dari REKAP Indikator Mutu 2026', (string) $k1->catatan_status);
        $this->assertStringContainsString('PJ tertulis: Asri / Nadia', (string) $k1->catatan_status);

        // Target "85,5" pada berkas terbaca sebagai 85.5.
        $this->assertSame(85.5, Indikator::query()->where('kode', 'MUT-K2-01')->value('target') + 0);

        // Operator "<=" ikut terbaca.
        $this->assertSame('<=', Indikator::query()->where('kode', 'MUT-KP-01')->value('operator'));
    }

    public function test_seeding_tidak_menulis_log_aktivitas(): void
    {
        $this->seedDataUji();

        $this->assertSame(0, DB::table('log_aktivitas')->count());
    }

    public function test_seeder_dilewati_dengan_pesan_bila_berkas_tidak_ada(): void
    {
        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);

        $this->seed();

        // Kelompok dan pengaturan tetap terisi, data master kosong.
        $this->assertSame(9, Kelompok::query()->count());
        $this->assertSame(0, Pegawai::query()->count());
        $this->assertSame(0, Indikator::query()->count());
    }
}
