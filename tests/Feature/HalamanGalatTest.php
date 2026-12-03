<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Halaman galat berbahasa Indonesia dan penanganan sesi kedaluwarsa (419). */
class HalamanGalatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Laravel mematikan cek CSRF saat tes, jadi 419 ditiru dengan abort().
        Route::middleware('web')->post('/uji-419', fn () => abort(419));
    }

    public function test_halaman_tidak_ditemukan_berbahasa_indonesia(): void
    {
        $this->get('/alamat-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Ke Beranda');
    }

    public function test_halaman_tanpa_akses_berbahasa_indonesia(): void
    {
        $this->actingAs($this->buatAkun(['pj_program']))
            ->get(route('pegawai.create'))
            ->assertForbidden()
            ->assertSee('Anda tidak punya akses ke halaman ini');
    }

    public function test_sesi_habis_diarahkan_ke_halaman_masuk_dengan_pesan(): void
    {
        $this->post('/uji-419')->assertRedirect(route('masuk'));

        $this->get(route('masuk'))->assertSee('Sesi Anda berakhir karena terlalu lama tidak aktif');
    }

    public function test_token_kedaluwarsa_saat_masuk_kembali_ke_formulir_dengan_isian(): void
    {
        $this->actingAs($this->buatAkun(['pj_program']))
            ->from(route('capaian.index'))
            ->post('/uji-419', ['analisa' => 'tetap ada', 'password' => 'rahasia'])
            ->assertRedirect(route('capaian.index'))
            ->assertSessionHas('peringatan')
            ->assertSessionHasInput('analisa', 'tetap ada')
            ->assertSessionMissing('_old_input.password');
    }
}
