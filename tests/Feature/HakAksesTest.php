<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Lokasi;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes pembatasan hak akses tiap peran. */
class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_ditolak_membuka_halaman_admin(): void
    {
        $this->seedDataUji();
        $petugas = $this->buatPetugas();

        $ditolak = [
            route('pengaturan.edit'),
            route('log.index'),
            route('cekdata.index'),
            route('pegawai.create'),
            route('indikator.create'),
            route('indikator.salin-tahun'),
            route('pegawai.akun-massal'),
        ];

        foreach ($ditolak as $alamat) {
            $this->actingAs($petugas)->get($alamat)->assertForbidden();
        }
    }

    public function test_petugas_ditolak_mengubah_data_pegawai(): void
    {
        $this->seedDataUji();

        $petugas = $this->buatPetugas();
        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($petugas)
            ->put(route('pegawai.update', $pegawai), ['nama' => 'Diubah Petugas', 'aktif' => '1'])
            ->assertForbidden();

        $this->assertSame('Setiana', $pegawai->fresh()->nama);

        $this->actingAs($petugas)
            ->post(route('pegawai.store'), ['nama' => 'Pegawai Baru', 'aktif' => '1'])
            ->assertForbidden();

        $this->actingAs($petugas)
            ->post(route('pegawai.alias.tambah', $pegawai), ['alias' => 'Coba'])
            ->assertForbidden();
    }

    public function test_petugas_boleh_melihat_detail_pegawai_dengan_form_terkunci(): void
    {
        $this->seedDataUji();

        $petugas = $this->buatPetugas();
        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($petugas)
            ->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('Setiana')
            ->assertSee('Peran Anda hanya dapat melihat')
            ->assertSee('disabled', false)
            ->assertDontSee('Simpan perubahan');
    }

    public function test_menu_admin_tidak_tampil_untuk_petugas(): void
    {
        $this->seedDataUji();

        $petugas = $this->buatPetugas();
        $admin = $this->buatAdmin();

        $halamanPetugas = $this->actingAs($petugas)->get(route('beranda'))->assertOk();
        $halamanPetugas->assertDontSee('Log aktivitas');
        $halamanPetugas->assertDontSee('Data perlu dicek');
        $halamanPetugas->assertDontSee('Pengaturan');

        // Admin tetap melihat menu tersebut.
        $halamanAdmin = $this->actingAs($admin)->get(route('beranda'))->assertOk();
        $halamanAdmin->assertSee('Log aktivitas');
        $halamanAdmin->assertSee('Data perlu dicek');
        $halamanAdmin->assertSee('Pengaturan');
    }

    public function test_petugas_boleh_melihat_data_master_lainnya(): void
    {
        $this->seedDataUji();
        $petugas = $this->buatPetugas();

        $indikator = Indikator::query()->first();
        $lokasi = Lokasi::query()->first();

        foreach ([
            route('pegawai.index'),
            route('indikator.index'),
            route('indikator.edit', $indikator),
            route('sasaran.index'),
            route('lokasi.index'),
            route('lokasi.edit', $lokasi),
            route('kelompok.index'),
        ] as $alamat) {
            $this->actingAs($petugas)->get($alamat)->assertOk();
        }
    }

    public function test_dinkes_hanya_boleh_melihat(): void
    {
        $this->seedDataUji();
        $dinkes = $this->buatAkun(['dinkes']);

        $this->actingAs($dinkes)->get(route('indikator.index'))->assertOk();
        $this->actingAs($dinkes)->get(route('pegawai.index'))->assertOk();

        $this->actingAs($dinkes)->get(route('indikator.create'))->assertForbidden();
        $this->actingAs($dinkes)->get(route('pengaturan.edit'))->assertForbidden();
        $this->actingAs($dinkes)->get(route('log.index'))->assertForbidden();

        $indikator = Indikator::query()->first();
        $this->actingAs($dinkes)->post(route('indikator.usulkan', $indikator))->assertForbidden();
    }

    public function test_tim_mutu_boleh_menambah_dan_mengubah_indikator(): void
    {
        $this->seedDataUji();
        $timMutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($timMutu)->get(route('indikator.create'))->assertOk();

        $this->actingAs($timMutu)->post(route('indikator.store'), [
            'tahun' => 2026,
            'kode' => 'UJI-TM',
            'nama' => 'Indikator oleh tim mutu',
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => '90',
            'operator' => '>=',
            'label' => ['MUTU'],
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Indikator::query()->where('kode', 'UJI-TM')->exists());

        // Tetapi tidak boleh mengelola pegawai atau pengaturan.
        $this->actingAs($timMutu)->get(route('pegawai.create'))->assertForbidden();
        $this->actingAs($timMutu)->get(route('pengaturan.edit'))->assertForbidden();
    }

    public function test_admin_tidak_dapat_mencabut_peran_admin_dirinya_sendiri(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->from(route('pegawai.show', $admin->pegawai))
            ->put(route('akun.perbarui', $admin), ['peran' => ['petugas'], 'aktif' => '1'])
            ->assertSessionHasErrors('peran');

        $this->assertContains('admin', $admin->fresh()->peran());
    }

    public function test_admin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->from(route('pegawai.show', $admin->pegawai))
            ->put(route('akun.perbarui', $admin), ['peran' => ['admin'], 'aktif' => '0'])
            ->assertSessionHasErrors('aktif');

        $this->assertTrue($admin->fresh()->aktif);
    }

    public function test_harus_selalu_ada_minimal_satu_admin_aktif(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $adminLain = $this->buatAdmin();

        // Masih ada dua admin, jadi satu boleh diturunkan perannya.
        $this->actingAs($admin)
            ->from(route('pegawai.show', $adminLain->pegawai))
            ->put(route('akun.perbarui', $adminLain), ['peran' => ['petugas'], 'aktif' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertNotContains('admin', $adminLain->fresh()->peran());
        $this->assertSame(1, User::jumlahAdminAktif());

        // Admin terakhir tidak boleh dicabut, bahkan oleh admin lain.
        $adminBaru = $this->buatAdmin();

        $this->actingAs($adminBaru)
            ->from(route('pegawai.show', $admin->pegawai))
            ->put(route('akun.perbarui', $admin), ['peran' => ['petugas'], 'aktif' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::jumlahAdminAktif());
    }

    public function test_pegawai_nonaktif_yang_admin_terakhir_akunnya_tetap_aktif(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->put(route('pegawai.update', $admin->pegawai), [
                'nama' => $admin->pegawai->nama,
                'aktif' => '0',
            ])
            ->assertSessionHasNoErrors();

        // Pegawai menjadi nonaktif, tetapi akun admin terakhir tetap aktif.
        $this->assertFalse($admin->pegawai->fresh()->aktif);
        $this->assertTrue($admin->fresh()->aktif);
        $this->assertStringContainsString('satu-satunya Admin aktif', (string) session('peringatan'));
    }

    /**
     * Tidak boleh ada tautan di Beranda yang berujung 403.
     *
     * Dulu tabel "Kesiapan data master" selalu menampilkan tombol "Lihat",
     * termasuk baris "Nama belum dicocokkan" yang hanya boleh dibuka Admin
     * dan Kepala Puskesmas. Petugas mengkliknya lalu kena halaman 403.
     */
    public function test_semua_tautan_di_beranda_dapat_dibuka_oleh_peran_pemiliknya(): void
    {
        $this->seedDataUji();

        $peran = [
            'admin' => $this->buatAdmin(),
            'kapus' => $this->buatKapus(),
            'petugas' => $this->buatPetugas(),
            'dinkes' => $this->buatAkun(['dinkes']),
        ];

        foreach ($peran as $nama => $pengguna) {
            $html = $this->actingAs($pengguna)->get(route('beranda'))
                ->assertOk()
                ->getContent();

            // Ambil seluruh tautan internal pada halaman Beranda.
            preg_match_all('/href="([^"]*)"/', $html, $cocok);
            $tautan = array_unique(array_filter(
                array_map(fn (string $t) => html_entity_decode($t), $cocok[1]),
                fn (string $t) => $t !== '' && ! str_contains($t, '/build/') && ! str_starts_with($t, '#')
                    // Berkas statis (favicon dan sejenisnya) dilayani web server, bukan Laravel.
                    && ! preg_match('/\.(svg|ico|png|jpg|css|js|txt)$/i', parse_url($t, PHP_URL_PATH) ?? '')
            ));

            $this->assertNotEmpty($tautan, "Beranda peran {$nama} tidak punya tautan sama sekali.");

            foreach ($tautan as $satu) {
                $balasan = $this->actingAs($pengguna)->get($satu);

                $this->assertNotSame(
                    403,
                    $balasan->getStatusCode(),
                    "Peran {$nama} melihat tautan {$satu} di Beranda, tetapi halamannya ditolak 403."
                );
                $this->assertNotSame(
                    404,
                    $balasan->getStatusCode(),
                    "Tautan {$satu} di Beranda peran {$nama} tidak ada halamannya."
                );
            }
        }
    }

    public function test_baris_kesiapan_yang_tidak_boleh_dibuka_petugas_ditandai(): void
    {
        $this->seedDataUji();

        $baris = collect($this->actingAs($this->buatPetugas())
            ->get(route('beranda'))
            ->viewData('kesiapan'));

        $cekData = $baris->firstWhere('judul', 'Nama belum dicocokkan');

        $this->assertNotNull($cekData);
        $this->assertFalse($cekData['bisaBuka'], 'Petugas tidak boleh diberi tautan ke halaman Data perlu dicek.');

        // Admin tetap mendapat tautannya.
        $barisAdmin = collect($this->actingAs($this->buatAdmin())
            ->get(route('beranda'))
            ->viewData('kesiapan'));

        $this->assertTrue($barisAdmin->firstWhere('judul', 'Nama belum dicocokkan')['bisaBuka']);
    }
}
