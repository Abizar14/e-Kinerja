<?php

namespace Tests\Feature;

use App\Models\Kelompok;
use App\Models\LogAktivitas;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes data master lokasi, kelompok, pengaturan, dan log. */
class MasterLainTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------- Lokasi

    public function test_lokasi_baru_dapat_disimpan_dengan_pembina(): void
    {
        $this->seedDataUji();

        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->post(route('lokasi.store'), [
                'nama' => 'Posyandu Cendrawasih',
                'jenis' => 'Posyandu',
                'kelurahan' => 'Sukamaju',
                'aktif' => '1',
                'pembina' => [$setiana->id],
            ])
            ->assertSessionHasNoErrors();

        $lokasi = Lokasi::query()->where('nama', 'Posyandu Cendrawasih')->firstOrFail();

        $this->assertSame('Sukamaju', $lokasi->kelurahan);
        $this->assertSame(['Setiana'], $lokasi->pembina->pluck('nama')->all());
    }

    public function test_nama_lokasi_tidak_boleh_sama(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('lokasi.create'))
            ->post(route('lokasi.store'), [
                'nama' => 'Posyandu Kutilang',
                'jenis' => 'Posyandu',
                'aktif' => '1',
            ])
            ->assertSessionHasErrors(['nama' => 'Nama lokasi ini sudah ada.']);
    }

    public function test_lokasi_tanpa_kelurahan_ditandai_di_daftar(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->get(route('lokasi.index'))
            ->assertOk()
            ->assertSee('lokasi belum punya kelurahan')
            ->assertSee('Belum diisi');
    }

    public function test_penyaring_lokasi_tanpa_kelurahan_bekerja(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->get(route('lokasi.index', ['tanpa_kelurahan' => 1]))
            ->assertOk()
            ->assertSee('Posyandu Kutilang')
            ->assertDontSee('Posyandu Merpati');
    }

    public function test_petugas_tidak_dapat_menambah_lokasi(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatPetugas())->get(route('lokasi.create'))->assertForbidden();

        $this->actingAs($this->buatPetugas())
            ->post(route('lokasi.store'), ['nama' => 'Posyandu Baru', 'jenis' => 'Posyandu', 'aktif' => '1'])
            ->assertForbidden();
    }

    // ----------------------------------------------------- Kelompok

    public function test_kelompok_menampilkan_jumlah_indikator_dan_pegawai(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->get(route('kelompok.index'))
            ->assertOk()
            ->assertSee('Klaster 1 - Manajemen')
            ->assertSee('Pencegahan dan Pengendalian Infeksi');

        $k1 = Kelompok::query()->where('kode', 'K1')->withCount('indikator')->firstOrFail();

        $this->assertSame(1, $k1->indikator_count);
    }

    public function test_kelompok_dapat_diubah_dan_ditambah(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $k1 = Kelompok::query()->where('kode', 'K1')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('kelompok.index'))
            ->put(route('kelompok.update', $k1), [
                'kode' => 'K1',
                'nama' => 'Klaster 1 - Manajemen Puskesmas',
                'jenis' => 'klaster',
                'urutan' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Klaster 1 - Manajemen Puskesmas', $k1->fresh()->nama);

        $this->actingAs($admin)
            ->from(route('kelompok.index'))
            ->post(route('kelompok.store'), [
                'kode' => 'K6',
                'nama' => 'Klaster 6 - Uji',
                'jenis' => 'klaster',
                'urutan' => 10,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(10, Kelompok::query()->count());
    }

    public function test_kode_kelompok_tidak_boleh_sama(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('kelompok.index'))
            ->post(route('kelompok.store'), [
                'kode' => 'K1',
                'nama' => 'Klaster kembar',
                'jenis' => 'klaster',
            ])
            ->assertSessionHasErrors(['kode' => 'Kode kelompok ini sudah dipakai.']);
    }

    // --------------------------------------------------- Pengaturan

    public function test_pengaturan_dapat_disimpan_admin(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('pengaturan.edit'))
            ->put(route('pengaturan.update'), [
                'nama_puskesmas' => 'Puskesmas Sukamaju',
                'nama_kabupaten' => 'Kabupaten Contoh',
                'tahun_aktif' => 2027,
                'batas_input_tanggal' => 10,
            ])
            ->assertSessionHasNoErrors();

        Setting::lupakanIngatan();

        $this->assertSame('Puskesmas Sukamaju', Setting::namaPuskesmas());
        $this->assertSame(2027, Setting::tahunAktif());
        $this->assertSame('10', Setting::ambil('batas_input_tanggal'));
    }

    public function test_batas_tanggal_input_harus_antara_1_sampai_28(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        foreach ([0, 29, 31] as $tanggal) {
            $this->actingAs($admin)
                ->from(route('pengaturan.edit'))
                ->put(route('pengaturan.update'), [
                    'nama_puskesmas' => 'Puskesmas Sukamaju',
                    'nama_kabupaten' => 'Kabupaten Contoh',
                    'tahun_aktif' => 2026,
                    'batas_input_tanggal' => $tanggal,
                ])
                ->assertSessionHasErrors(['batas_input_tanggal' => 'Batas tanggal input harus antara 1 sampai 28.']);
        }
    }

    public function test_tahun_aktif_mengubah_badge_di_kanan_atas(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->get(route('beranda'))->assertOk()->assertSee('Tahun 2026');

        $this->actingAs($admin)->put(route('pengaturan.update'), [
            'nama_puskesmas' => 'Puskesmas Sukamaju',
            'nama_kabupaten' => 'Kabupaten Contoh',
            'tahun_aktif' => 2027,
            'batas_input_tanggal' => 5,
        ]);

        Setting::lupakanIngatan();

        $this->actingAs($admin)->get(route('beranda'))->assertOk()->assertSee('Tahun 2027');
    }

    public function test_hanya_admin_yang_dapat_mengubah_pengaturan(): void
    {
        $this->seedDataUji();

        foreach (['kapus', 'tim_mutu', 'petugas', 'dinkes'] as $peran) {
            $akun = $this->buatAkun([$peran]);

            $this->actingAs($akun)->get(route('pengaturan.edit'))->assertForbidden();
            $this->actingAs($akun)->put(route('pengaturan.update'), [
                'nama_puskesmas' => 'Diubah',
                'nama_kabupaten' => 'Diubah',
                'tahun_aktif' => 2026,
                'batas_input_tanggal' => 5,
            ])->assertForbidden();
        }
    }

    // ---------------------------------------------------------- Log

    public function test_log_dapat_disaring_dan_dicari(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($admin)->put(route('pegawai.update', $pegawai), [
            'nama' => 'Setiana',
            'profesi' => 'Bidan Koordinator',
            'aktif' => '1',
        ]);

        $this->actingAs($admin)
            ->get(route('log.index', ['objek' => 'pegawai']))
            ->assertOk()
            ->assertSee('Bidan Koordinator');

        $this->actingAs($admin)
            ->get(route('log.index', ['cari' => 'Bidan Koordinator']))
            ->assertOk()
            ->assertSee('ubah');

        $this->assertGreaterThan(0, LogAktivitas::query()->where('objek', 'pegawai')->count());
    }

    public function test_petugas_tidak_dapat_membuka_log(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatPetugas())->get(route('log.index'))->assertForbidden();
    }
}
