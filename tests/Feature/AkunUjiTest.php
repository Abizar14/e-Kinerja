<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Pegawai;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AkunUjiTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_akun_uji_lalu_menghapusnya_tanpa_mengganggu_pj_asli(): void
    {
        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');

        $indikator = Indikator::create([
            'tahun' => 2026, 'kode' => 'MUT-K1-02', 'nama' => 'Laporan tepat waktu',
            'tipe_input' => 'rasio_bulanan', 'satuan' => '%', 'target' => 85,
            'operator' => '>=', 'status' => 'ditetapkan', 'aktif' => true,
        ]);
        $pjAsli = Pegawai::create(['nama' => 'PJ Asli', 'profesi' => 'Bidan', 'aktif' => true]);
        $indikator->pj()->sync([$pjAsli->id]);

        $this->artisan('ekinerja:akun-uji')->assertSuccessful();
        $this->artisan('ekinerja:akun-uji')->assertSuccessful(); // aman diulang

        $this->assertSame(5, User::query()->where('username', 'like', 'uji.%')->count());
        $pj = User::query()->where('username', 'uji.pj')->first();
        $this->assertSame(['pj_program'], $pj->peran());
        $this->assertEqualsCanonicalizing([$pjAsli->id, $pj->pegawai_id], $indikator->pj()->pluck('pegawai.id')->all());

        $this->post(route('masuk'), ['username' => 'uji.mutu', 'password' => 'Uji12345']);
        $this->assertAuthenticated();

        $this->artisan('ekinerja:akun-uji --hapus')->assertSuccessful();

        $this->assertSame(0, User::query()->where('username', 'like', 'uji.%')->count());
        $this->assertSame([$pjAsli->id], $indikator->pj()->pluck('pegawai.id')->all());
        $this->assertTrue(Pegawai::query()->whereKey($pjAsli->id)->exists());
    }
}
