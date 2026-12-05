<?php

namespace Tests\Feature;

use App\Models\Minilokakarya;
use App\Models\Pegawai;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Draf undangan, lampiran agenda, daftar hadir, dan templat agenda minilokakarya. */
class MinilokakaryaUndanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
        Setting::simpan('nama_puskesmas', 'Puskesmas Fiktif');
    }

    public function test_agenda_dipecah_menjadi_baris_tabel(): void
    {
        $catatan = new Minilokakarya(['tahun' => 2026, 'bulan' => 11]);
        $catatan->agenda = "13.00-13.15 | Pembukaan | Kepala\n\n | Analisa masalah | Klaster 1 s/d 5\n3. Acara tanpa garis";

        $this->assertSame([
            ['pukul' => '13.00-13.15', 'acara' => 'Pembukaan', 'pj' => 'Kepala'],
            ['pukul' => '', 'acara' => 'Analisa masalah', 'pj' => 'Klaster 1 s/d 5'],
            ['pukul' => '', 'acara' => 'Acara tanpa garis', 'pj' => ''],
        ], $catatan->barisAgenda());

        // Templat memakai nama bulan data.
        $this->assertStringContainsString('hasil kegiatan bulan November', Minilokakarya::templatAgenda(11));
    }

    public function test_bulan_rapat_dari_tanggal_atau_bulan_berikutnya(): void
    {
        $this->assertSame([12, 2026], (new Minilokakarya(['tahun' => 2026, 'bulan' => 11]))->bulanRapat());
        $this->assertSame([1, 2027], (new Minilokakarya(['tahun' => 2026, 'bulan' => 12]))->bulanRapat());
        $this->assertSame([12, 2026], (new Minilokakarya(['tahun' => 2026, 'bulan' => 11, 'tanggal_rapat' => '2026-12-07']))->bulanRapat());
    }

    public function test_catatan_baru_terisi_templat_agenda_dan_data_rapat_tersimpan(): void
    {
        $mutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($mutu)->get(route('minilokakarya.index', ['tahun' => 2026, 'bulan' => 11]))
            ->assertOk()
            ->assertSee('Pengenalan program baru')
            ->assertSee(e(route('minilokakarya.undangan', ['tahun' => 2026, 'bulan' => 11])), false);

        $this->actingAs($mutu)->post(route('minilokakarya.simpan'), [
            'tahun' => 2026, 'bulan' => 11,
            'tanggal_rapat' => '2026-12-07', 'jam_mulai' => '13.00', 'tempat' => 'Ruang rapat fiktif',
            'nomor_surat' => '400.7/0001/FIKTIF', 'tanggal_surat' => '2026-12-04',
            'agenda' => "13.00-13.15 | Pembukaan | Kepala\n13.15-13.45 | Pengenalan e-Kinerja | Tim Mutu",
        ])->assertRedirect();

        $catatan = Minilokakarya::where(['tahun' => 2026, 'bulan' => 11])->firstOrFail();
        $this->assertSame('13.00', $catatan->jam_mulai);
        $this->assertSame('400.7/0001/FIKTIF', $catatan->nomor_surat);
        $this->assertSame('2026-12-04', $catatan->tanggal_surat->format('Y-m-d'));
    }

    public function test_draf_undangan_berisi_data_rapat_kop_dan_agenda(): void
    {
        Setting::simpan('kop_instansi', "PEMERINTAH KOTA FIKTIF\nDINAS KESEHATAN");
        Setting::simpan('kop_alamat', 'Jalan Fiktif No. 1');
        Setting::simpan('kepala_nama', 'dr. Kepala Fiktif');
        Setting::simpan('kepala_nip', '123');

        Minilokakarya::create([
            'tahun' => 2026, 'bulan' => 11,
            'tanggal_rapat' => '2026-12-07', 'jam_mulai' => '13.00', 'tempat' => 'Ruang rapat fiktif',
            'nomor_surat' => '400.7/0001/FIKTIF', 'tanggal_surat' => '2026-12-04',
            'agenda' => "13.00-13.15 | Pembukaan | Kepala\n13.15-13.45 | Pengenalan e-Kinerja | Tim Mutu",
        ]);

        $this->actingAs($this->buatAkun(['kapus']))
            ->get(route('minilokakarya.undangan', ['tahun' => 2026, 'bulan' => 11]))
            ->assertOk()
            ->assertSee('NOTA DINAS')
            ->assertSee('Lokakarya Mini Bulan Desember')
            ->assertSee('PEMERINTAH KOTA FIKTIF')
            ->assertSee('Jalan Fiktif No. 1')
            ->assertSee('400.7/0001/FIKTIF')
            ->assertSee('04 Desember 2026')
            ->assertSee('Senin, 07 Desember 2026')
            ->assertSee('13.00')
            ->assertSee('Ruang rapat fiktif')
            ->assertSee('dr. Kepala Fiktif')
            ->assertSee('NIP. 123')
            ->assertSee('Agenda Lokmin Bulan Desember Tahun 2026')
            ->assertSee('Pengenalan e-Kinerja');
    }

    public function test_daftar_hadir_hanya_pegawai_aktif(): void
    {
        Pegawai::create(['nama' => 'Pegawai Aktif Fiktif', 'nip' => '999', 'jabatan' => 'Perawat', 'aktif' => true]);
        Pegawai::create(['nama' => 'Pegawai Pensiun Fiktif', 'aktif' => false]);

        $this->actingAs($this->buatAkun(['tim_mutu']))
            ->get(route('minilokakarya.daftar-hadir', ['tahun' => 2026, 'bulan' => 11]))
            ->assertOk()
            ->assertSee('Daftar Hadir')
            ->assertSee('Lokakarya Mini Bulan Desember Tahun 2026')
            ->assertSee('Pegawai Aktif Fiktif')
            ->assertSee('NIP. 999')
            ->assertDontSee('Pegawai Pensiun Fiktif');
    }

    public function test_pj_tidak_bisa_membuka_undangan_dan_daftar_hadir(): void
    {
        $pj = $this->buatAkun(['pj_program']);

        $this->actingAs($pj)->get(route('minilokakarya.undangan'))->assertForbidden();
        $this->actingAs($pj)->get(route('minilokakarya.daftar-hadir'))->assertForbidden();
        $this->actingAs($pj)->get(route('minilokakarya.index'))
            ->assertOk()
            ->assertDontSee('/laporan/minilokakarya/undangan', false);
    }

    public function test_admin_menyimpan_kop_surat_di_pengaturan(): void
    {
        $this->actingAs($this->buatAdmin())->put(route('pengaturan.update'), [
            'nama_puskesmas' => 'Puskesmas Fiktif',
            'nama_kabupaten' => 'Kota Fiktif',
            'tahun_aktif' => 2026,
            'batas_input_tanggal' => 5,
            'kop_instansi' => "PEMERINTAH KOTA FIKTIF\nDINAS KESEHATAN",
            'kepala_nama' => 'dr. Kepala Fiktif',
            'kepala_nip' => '',
        ])->assertRedirect();

        Setting::lupakanIngatan();
        $this->assertSame("PEMERINTAH KOTA FIKTIF\nDINAS KESEHATAN", Setting::ambil('kop_instansi'));
        $this->assertSame('dr. Kepala Fiktif', Setting::ambil('kepala_nama'));
        $this->assertSame('', Setting::ambil('kepala_nip'));
    }
}
