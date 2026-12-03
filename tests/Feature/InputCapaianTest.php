<?php

namespace Tests\Feature;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Input capaian bulanan sesuai PRD F1.1 dan F1.2. */
class InputCapaianTest extends TestCase
{
    use RefreshDatabase;

    private Indikator $indikator;

    private User $pj;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');

        // Masih dalam batas pengisian bulan Maret (batas 5 April).
        Carbon::setTestNow('2026-04-02 10:00:00');

        $this->indikator = Indikator::create([
            'tahun' => 2026,
            'kode' => 'MUT-UJI-01',
            'nama' => 'Kepatuhan uji',
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => 80,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);
        $this->indikator->aturLabel(['MUTU']);

        $this->pj = $this->buatAkun(['pj_program']);
        $this->indikator->pj()->sync([$this->pj->pegawai_id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function kirim(User $user, array $isi, int $bulan = 3)
    {
        return $this->actingAs($user)->post(route('capaian.simpan'), [
            'tahun' => 2026,
            'bulan' => $bulan,
            'capaian' => [$this->indikator->id => $isi],
        ]);
    }

    private function capaian(int $bulan = 3): ?Capaian
    {
        return Capaian::query()->where(['indikator_id' => $this->indikator->id, 'bulan' => $bulan])->first();
    }

    public function test_pj_mengisi_pembilang_penyebut_persen_dihitung_sistem(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10'])->assertSessionHasNoErrors();

        $this->assertSame(90.0, (float) $this->capaian()->nilai);
        $this->assertSame('terkirim', $this->capaian()->status);
    }

    public function test_penyebut_tetap_diisi_sistem_pj_cukup_isi_pembilang(): void
    {
        $this->indikator->update(['penyebut_tetap' => 45]);

        // Penyebut yang dikirim (mis. diubah lewat alat pengembang) diabaikan.
        $this->kirim($this->pj, ['pembilang' => '40', 'penyebut' => '999'])->assertSessionHasNoErrors();
        $this->assertSame(45.0, (float) $this->capaian()->penyebut);
        $this->assertSame(88.89, round((float) $this->capaian()->nilai, 2));

        // Pembilang tetap tidak boleh melebihi penyebut tetap.
        $this->kirim($this->pj, ['pembilang' => '50']);
        $this->assertSame(40.0, (float) $this->capaian()->pembilang);

        // Mengosongkan pembilang menghapus angka bulan itu.
        $this->kirim($this->pj, ['pembilang' => '']);
        $this->assertNull($this->capaian());

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('Penyebut tetap 45')
            ->assertDontSee('name="capaian['.$this->indikator->id.'][penyebut]"', false);
    }

    public function test_penyebut_tetap_tidak_mengubah_angka_lama_yang_pembilangnya_sama(): void
    {
        $this->kirim($this->pj, ['pembilang' => '36', 'penyebut' => '40']);
        $this->assertSame(40.0, (float) $this->capaian()->penyebut);

        $this->indikator->update(['penyebut_tetap' => 45]);

        $this->kirim($this->pj, ['pembilang' => '36'])->assertSessionHas('pesan', fn ($p) => str_contains($p, 'Tidak ada angka yang berubah'));
        $this->assertSame(40.0, (float) $this->capaian()->penyebut);

        $this->kirim($this->pj, ['pembilang' => '40']);
        $this->assertSame(45.0, (float) $this->capaian()->penyebut);
    }

    public function test_mengubah_penyebut_tetap_membuat_indikator_perlu_ditetapkan_ulang(): void
    {
        $mutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($mutu)->put(route('indikator.update', $this->indikator), [
            'tahun' => 2026, 'kode' => 'MUT-UJI-01', 'nama' => 'Kepatuhan uji',
            'tipe_input' => 'rasio_bulanan', 'satuan' => '%', 'target' => '80',
            'operator' => '>=', 'sifat' => 'bulanan', 'penyebut_tetap' => '1.250',
            'label' => ['MUTU'], 'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $this->indikator->refresh();
        $this->assertSame(1250.0, $this->indikator->penyebut_tetap);
        $this->assertSame('diusulkan', $this->indikator->status);
    }

    public function test_pembilang_lebih_besar_dari_penyebut_ditolak(): void
    {
        $this->kirim($this->pj, ['pembilang' => '12', 'penyebut' => '10'])
            ->assertSessionHas('peringatan', fn ($teks) => str_contains($teks, 'pembilang lebih besar dari penyebut'));

        $this->assertNull($this->capaian());
    }

    public function test_indikator_bertanda_boleh_lebih_100_menerima_pembilang_lebih_besar(): void
    {
        $this->indikator->update(['boleh_lebih_100' => true]);

        $this->kirim($this->pj, ['pembilang' => '12', 'penyebut' => '10']);

        $this->assertSame(120.0, (float) $this->capaian()->nilai);
    }

    public function test_penyebut_nol_tersimpan_sebagai_tidak_ada_sasaran(): void
    {
        $this->kirim($this->pj, ['pembilang' => '0', 'penyebut' => '0'])->assertSessionHasNoErrors();

        $this->assertNotNull($this->capaian());
        $this->assertNull($this->capaian()->nilai);

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertOk()
            ->assertSee('Tidak ada sasaran bulan ini');
    }

    public function test_di_bawah_target_wajib_analisa_dan_rtl(): void
    {
        $this->kirim($this->pj, ['pembilang' => '5', 'penyebut' => '10']);
        $this->assertNull($this->capaian(), 'Tanpa analisa dan RTL tidak boleh tersimpan.');

        $this->kirim($this->pj, ['pembilang' => '5', 'penyebut' => '10', 'analisa' => 'Alat rusak', 'rtl' => 'Ajukan perbaikan']);
        $this->assertSame(50.0, (float) $this->capaian()->nilai);
    }

    public function test_lewat_batas_tanggal_pj_ditolak_tetapi_tim_mutu_boleh(): void
    {
        Carbon::setTestNow('2026-04-10 10:00:00'); // batas Maret: 5 April

        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);
        $this->assertNull($this->capaian());

        $this->kirim($this->buatAkun(['tim_mutu']), ['pembilang' => '9', 'penyebut' => '10']);
        $this->assertSame(90.0, (float) $this->capaian()->nilai);
    }

    public function test_rekap_mutu_menampilkan_kolom_bulanan_dan_status_kuning(): void
    {
        $this->kirim($this->pj, ['pembilang' => '7', 'penyebut' => '10', 'analisa' => 'a', 'rtl' => 'b']);

        $this->actingAs($this->pj)->get(route('rekap.mutu', ['tahun' => 2026]))
            ->assertOk()
            ->assertSeeInOrder(['Jan', 'Feb', 'Mar', 'Des', 'Semester 1'])
            ->assertSee('70%')
            ->assertSee('Mendekati') // 70% >= 80% x 80
            ->assertSee('≥ 80%');

        // Februari sudah lewat batas, jadi diisi Tim Mutu.
        $this->kirim($this->buatAkun(['tim_mutu']), ['pembilang' => '1', 'penyebut' => '10', 'analisa' => 'a', 'rtl' => 'b'], 2);

        $this->actingAs($this->pj)->get(route('rekap.mutu', ['tahun' => 2026]))
            ->assertSee('40%') // (1 + 7) / (10 + 10)
            ->assertSee('Kurang');
    }

    public function test_rekap_mutu_menampilkan_ringkasan_status_dan_per_kelompok(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);

        $this->actingAs($this->pj)->get(route('rekap.mutu', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('Status setahun')
            ->assertSee('Persentase indikator tercapai per kelompok')
            ->assertSee('1 dari 1 dinilai');
    }

    public function test_verifikasi_mengunci_dan_buka_kunci_tercatat_di_log(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);
        $timMutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($timMutu)->post(route('capaian.verifikasi', $this->capaian()));
        $this->assertSame('terverifikasi', $this->capaian()->status);

        // PJ tidak bisa mengubah angka yang sudah diverifikasi.
        $this->kirim($this->pj, ['pembilang' => '5', 'penyebut' => '10', 'analisa' => 'a', 'rtl' => 'b']);
        $this->assertSame(90.0, (float) $this->capaian()->nilai);

        // Buka kunci wajib alasan, dan tercatat di log (PRD R8).
        $this->actingAs($timMutu)->post(route('capaian.buka-kunci', $this->capaian()), [])
            ->assertSessionHasErrors('catatan');
        $this->actingAs($timMutu)->post(route('capaian.buka-kunci', $this->capaian()), ['catatan' => 'Salah ketik penyebut']);

        $this->assertSame('terkirim', $this->capaian()->status);
        $this->assertTrue(
            \App\Models\LogAktivitas::query()->where('aksi', 'buka_kunci_capaian')
                ->where('detail', 'like', '%Salah ketik penyebut%')->exists()
        );
    }

    public function test_simpan_ulang_tanpa_perubahan_tidak_menghapus_verifikasi(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10'])
            ->assertSessionHas('pesan', '1 indikator bulan Maret berhasil disimpan.');

        $timMutu = $this->buatAkun(['tim_mutu']);
        $this->actingAs($timMutu)->post(route('capaian.verifikasi', $this->capaian()));

        // Tim Mutu menekan Simpan lagi; baris terkunci tidak ikut berubah.
        $this->kirim($timMutu, ['pembilang' => '5', 'penyebut' => '10', 'analisa' => 'a', 'rtl' => 'b']);
        $this->assertSame(90.0, (float) $this->capaian()->nilai);

        $this->assertSame('terverifikasi', $this->capaian()->status);
    }

    public function test_halaman_input_menampilkan_nama_pengisi(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('oleh '.$this->pj->namaTampil());
    }

    public function test_spm_bulanan_dibandingkan_dengan_sasaran_kumulatif(): void
    {
        $this->indikator->update(['tipe_input' => 'kumulatif_sasaran', 'satuan' => 'orang', 'target' => 100, 'sasaran_dkk' => 100]);
        Capaian::create(['indikator_id' => $this->indikator->id, 'bulan' => 2, 'pembilang' => 40, 'status' => 'terkirim']);

        $this->kirim($this->pj, ['pembilang' => '10'])->assertSessionHasNoErrors();

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSeeInOrder(['Sampai bulan ini: 50', 'dari sasaran 100', '(50%)'])
            ->assertDontSee('Di bawah target');
    }

    public function test_halaman_input_membuka_bulan_lalu_secara_bawaan(): void
    {
        // Sekarang 2 April: bulan yang dilaporkan Maret.
        $this->actingAs($this->pj)->get(route('capaian.index'))
            ->assertOk()
            ->assertSee('Isian bulan Maret 2026')
            ->assertSee('Simpan capaian Maret');
    }

    public function test_bulan_berjalan_diberi_peringatan_dan_bulan_depan_ditolak(): void
    {
        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 4]))
            ->assertSee('masih berjalan');

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 5]))
            ->assertSee('belum berjalan')
            ->assertDontSee('Simpan capaian Mei');

        $this->kirim($this->buatAkun(['tim_mutu']), ['pembilang' => '9', 'penyebut' => '10'], 5);
        $this->assertNull($this->capaian(5), 'Bulan yang belum berjalan tidak boleh terisi, oleh siapa pun.');
    }

    public function test_mengosongkan_kolom_menghapus_angka_yang_salah_bulan(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10'], 4);
        $this->assertNotNull($this->capaian(4));

        $this->kirim($this->pj, ['pembilang' => '', 'penyebut' => '', 'analisa' => '', 'rtl' => ''], 4)
            ->assertSessionHas('pesan', fn ($teks) => str_contains($teks, 'dihapus karena kolomnya dikosongkan: MUT-UJI-01'));

        $this->assertNull($this->capaian(4));
    }

    public function test_angka_terverifikasi_tidak_bisa_dihapus_pj(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);
        $this->actingAs($this->buatAkun(['tim_mutu']))->post(route('capaian.verifikasi', $this->capaian()));

        $this->kirim($this->pj, ['pembilang' => '', 'penyebut' => '']);

        $this->assertNotNull($this->capaian());
    }

    public function test_tim_mutu_memeriksa_dulu_sebelum_verifikasi(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);
        $timMutu = $this->buatAkun(['tim_mutu']);
        $capaian = $this->capaian();

        // Mode periksa: angka PJ tidak bisa diubah Tim Mutu, ada tombol Periksa.
        $this->actingAs($timMutu)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3, 'status' => 'menunggu']))
            ->assertOk()
            ->assertSee(route('capaian.periksa', $capaian), false)
            ->assertDontSee('name="capaian['.$this->indikator->id.'][analisa]"', false)
            ->assertSee('Verifikasi semua yang menunggu (1)');

        // Mode isi atas nama PJ: kolom muncul.
        $this->actingAs($timMutu)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3, 'mode' => 'isi']))
            ->assertSee('name="capaian['.$this->indikator->id.'][analisa]"', false);

        // PJ tidak melihat tombol Periksa.
        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertDontSee(route('capaian.periksa', $capaian), false);

        $this->actingAs($timMutu)->get(route('capaian.periksa', $capaian))
            ->assertOk()
            ->assertSee('Memenuhi target')
            ->assertSee('Ya, verifikasi dan kunci')
            ->assertSee('Kembalikan ke PJ');

        $this->actingAs($this->pj)->get(route('capaian.periksa', $capaian))->assertForbidden();

        $this->actingAs($timMutu)->post(route('capaian.verifikasi', $capaian))
            ->assertRedirect(route('capaian.index', ['tahun' => 2026, 'bulan' => 3, 'status' => 'menunggu']));
        $this->assertSame('terverifikasi', $this->capaian()->status);

        $this->actingAs($timMutu)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('form="buka-'.$capaian->id.'"', false)
            ->assertSee('Tidak ada angka bulan Maret yang menunggu verifikasi');

        $this->actingAs($timMutu)->post(route('capaian.buka-kunci', $capaian), ['catatan' => 'Penyebut salah']);

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('Catatan Tim Mutu: Penyebut salah')
            ->assertSee('name="capaian['.$this->indikator->id.'][pembilang]"', false);
    }

    public function test_di_bawah_target_tanpa_analisa_tidak_bisa_diverifikasi(): void
    {
        // Data impor atau isian lama: di bawah target tanpa analisa.
        $capaian = Capaian::create([
            'indikator_id' => $this->indikator->id, 'bulan' => 3,
            'pembilang' => 5, 'penyebut' => 10, 'nilai' => 50, 'status' => 'terkirim',
        ]);
        $timMutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($timMutu)->get(route('capaian.periksa', $capaian))
            ->assertSee('Analisa atau RTL belum diisi')
            ->assertDontSee('Ya, verifikasi dan kunci');

        $this->actingAs($timMutu)->post(route('capaian.verifikasi', $capaian))
            ->assertSessionHas('peringatan', fn ($t) => str_contains($t, 'Belum bisa diverifikasi'));
        $this->assertSame('terkirim', $capaian->fresh()->status);

        // Verifikasi sebulan melewati baris ini.
        $this->actingAs($timMutu)->get(route('capaian.verifikasi-bulan.konfirmasi', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('Tidak ikut diverifikasi (1)');
        $this->actingAs($timMutu)->post(route('capaian.verifikasi-bulan'), ['tahun' => 2026, 'bulan' => 3])
            ->assertSessionHas('peringatan', fn ($t) => str_contains($t, 'MUT-UJI-01'));
        $this->assertSame('terkirim', $capaian->fresh()->status);
    }

    public function test_di_bawah_target_dengan_analisa_boleh_diverifikasi(): void
    {
        $this->kirim($this->pj, ['pembilang' => '5', 'penyebut' => '10', 'analisa' => 'Alat rusak', 'rtl' => 'Ajukan perbaikan']);

        $this->actingAs($this->buatAkun(['tim_mutu']))->post(route('capaian.verifikasi', $this->capaian()));

        $this->assertSame('terverifikasi', $this->capaian()->status);
    }

    public function test_tim_mutu_mengembalikan_ke_pj_dengan_alasan(): void
    {
        $this->kirim($this->pj, ['pembilang' => '5', 'penyebut' => '10', 'analisa' => 'x', 'rtl' => 'y']);
        $timMutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($timMutu)->post(route('capaian.kembalikan', $this->capaian()), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($timMutu)->post(route('capaian.kembalikan', $this->capaian()), ['catatan' => 'Analisa terlalu singkat']);
        $this->assertSame('draf', $this->capaian()->status);
        $this->assertTrue(\App\Models\LogAktivitas::query()->where('aksi', 'kembalikan_capaian')->exists());

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('Dikembalikan')
            ->assertSee('Alasan: Analisa terlalu singkat');
        $this->actingAs($this->pj)->get(route('beranda'))
            ->assertSee('dikembalikan Tim Mutu untuk diperbaiki');

        // PJ memperbaiki: status kembali Terkirim.
        $this->kirim($this->pj, ['pembilang' => '5', 'penyebut' => '10', 'analisa' => 'Alat rusak sejak Februari', 'rtl' => 'y']);
        $this->assertSame('terkirim', $this->capaian()->status);
    }

    public function test_indikator_kumulatif_diberi_petunjuk_dan_peringatan_bila_turun(): void
    {
        $this->indikator->update(['sifat' => 'kumulatif']);
        Capaian::create(['indikator_id' => $this->indikator->id, 'bulan' => 2, 'nilai' => 60, 'pembilang' => 6, 'penyebut' => 10, 'status' => 'terkirim']);

        $this->actingAs($this->pj)->get(route('capaian.index', ['tahun' => 2026, 'bulan' => 3]))
            ->assertSee('Kumulatif: isi jumlah sejak Januari')
            ->assertSee('Februari: 60%');

        $this->kirim($this->pj, ['pembilang' => '3', 'penyebut' => '10', 'analisa' => 'a', 'rtl' => 'b'])
            ->assertSessionHas('peringatan', fn ($t) => str_contains($t, 'lebih kecil dari bulan sebelumnya'));
        $this->assertSame(30.0, (float) $this->capaian()->nilai);

        $this->actingAs($this->buatAkun(['tim_mutu']))->get(route('capaian.periksa', $this->capaian()))
            ->assertSee('Indikator ini kumulatif, tetapi angkanya turun');
    }

    public function test_rekap_menandai_angka_yang_belum_diverifikasi(): void
    {
        $this->kirim($this->pj, ['pembilang' => '9', 'penyebut' => '10']);

        $this->actingAs($this->pj)->get(route('rekap.mutu', ['tahun' => 2026]))
            ->assertSee('title="Belum diverifikasi Tim Mutu"', false);

        $this->actingAs($this->buatAkun(['tim_mutu']))->post(route('capaian.verifikasi', $this->capaian()));

        $this->actingAs($this->pj)->get(route('rekap.mutu', ['tahun' => 2026]))
            ->assertDontSee('title="Belum diverifikasi Tim Mutu"', false);
    }

    public function test_target_semakin_kecil_ditulis_sebagai_batas_maksimal(): void
    {
        $this->indikator->update(['operator' => '<=', 'target' => 2]);

        $this->assertSame('maks. 2%', $this->indikator->fresh()->teksTarget());
    }
}
