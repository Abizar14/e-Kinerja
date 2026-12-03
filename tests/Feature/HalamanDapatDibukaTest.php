<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Lokasi;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Memastikan setiap halaman Fase 0 dapat dibuka tanpa galat. */
class HalamanDapatDibukaTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_admin_terbuka(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();
        $indikator = Indikator::query()->where('kode', 'MUT-K1-03')->firstOrFail();
        $lokasi = Lokasi::query()->first();

        $alamat = [
            route('beranda'),
            route('pegawai.index'),
            route('pegawai.index', ['cari' => 'kutilang', 'akun' => 'belum', 'status' => 'aktif']),
            route('pegawai.create'),
            route('pegawai.show', $pegawai),
            route('pegawai.akun-massal'),
            route('pegawai.akun-massal.hasil'),
            route('indikator.index'),
            route('indikator.index', ['tanpa_pj' => 1, 'label' => 'MUTU', 'status' => 'ditetapkan']),
            route('indikator.create'),
            route('indikator.edit', $indikator),
            route('indikator.salin-tahun'),
            route('sasaran.index'),
            route('lokasi.index'),
            route('lokasi.index', ['tanpa_kelurahan' => 1]),
            route('lokasi.create'),
            route('lokasi.edit', $lokasi),
            route('kelompok.index'),
            route('cekdata.index'),
            route('log.index'),
            route('pengaturan.edit'),
            route('sandi.form'),
        ];

        foreach ($alamat as $satu) {
            $this->actingAs($admin)->get($satu)->assertOk();
        }
    }

    public function test_halaman_penanda_fase_terbuka(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        // Capaian, SPM, dan mutu sudah dibangun di Fase 1, jadi tidak lagi
        // memakai halaman penanda.
        foreach (['pkp', 'lokmin', 'bok', 'pendapatan'] as $modul) {
            $this->actingAs($admin)
                ->get(route('fase', $modul))
                ->assertOk()
                ->assertSee('Dibangun di Fase');
        }

        $this->actingAs($admin)->get(route('fase', 'tidak-ada'))->assertNotFound();
    }

    public function test_halaman_masuk_terbuka_untuk_tamu(): void
    {
        $this->get(route('masuk'))->assertOk()->assertSee('Masuk ke aplikasi');
    }

    public function test_kapus_dan_petugas_dapat_membuka_halaman_yang_diizinkan(): void
    {
        $this->seedDataUji();

        $kapus = $this->buatKapus();
        $petugas = $this->buatPetugas();

        foreach ([route('beranda'), route('indikator.index'), route('pegawai.index'), route('lokasi.index')] as $satu) {
            $this->actingAs($kapus)->get($satu)->assertOk();
            $this->actingAs($petugas)->get($satu)->assertOk();
        }

        // Kepala Puskesmas boleh melihat log dan data perlu dicek.
        $this->actingAs($kapus)->get(route('log.index'))->assertOk();
        $this->actingAs($kapus)->get(route('cekdata.index'))->assertOk();
    }

    public function test_beranda_menampilkan_kesiapan_data_master(): void
    {
        $this->seedDataUji();
        NamaBelumCocok::query()->delete();

        $this->actingAs($this->buatAdmin())
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Kesiapan data master')
            ->assertSee('Nama belum dicocokkan')
            ->assertSee('Beres');
    }
}
