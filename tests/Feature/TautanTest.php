<?php

namespace Tests\Feature;

use App\Models\Kelompok;
use App\Models\LogAktivitas;
use App\Models\Setting;
use App\Models\Tautan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tautan web pelaporan: tampil di Beranda, dikelola Admin dan Tim Mutu. */
class TautanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/tidak-ada.json')]);
        $this->seed();
        Setting::simpan('tahun_aktif', '2026');
    }

    private function buatTautan(array $atribut = []): Tautan
    {
        return Tautan::create($atribut + [
            'kelompok_id' => Kelompok::where('kode', 'K4')->value('id'),
            'bagian' => 'TB',
            'nama' => 'SITB',
            'url' => 'https://sitb.example.go.id/app',
            'tingkat' => 'pusat',
            'aktif' => true,
        ]);
    }

    public function test_beranda_dan_daftar_menampilkan_tautan_aktif_per_klaster(): void
    {
        $this->buatTautan();
        $this->buatTautan(['nama' => 'Aplikasi lama', 'url' => 'https://lama.example.go.id', 'aktif' => false]);

        $pj = $this->buatAkun(['pj_program']);

        $this->actingAs($pj)->get(route('beranda'))
            ->assertOk()
            ->assertSee('Tautan pelaporan')
            ->assertSee('Klaster 4 - Penanggulangan Penyakit Menular')
            ->assertSee('href="https://sitb.example.go.id/app"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertDontSee('Aplikasi lama');

        $this->actingAs($pj)->get(route('tautan.index'))
            ->assertOk()
            ->assertSee('SITB')
            ->assertDontSee('Aplikasi lama')
            ->assertDontSee('Tambah tautan');

        $this->actingAs($pj)->get(route('tautan.index', ['cari' => 'tidak-ada-yang-cocok']))
            ->assertSee('Tidak ada tautan yang cocok.');
    }

    public function test_pj_tidak_bisa_mengelola_tautan(): void
    {
        $tautan = $this->buatTautan();
        $pj = $this->buatAkun(['pj_program']);

        $this->actingAs($pj)->get(route('tautan.create'))->assertForbidden();
        $this->actingAs($pj)->post(route('tautan.store'), ['nama' => 'X', 'url' => 'https://x.go.id'])->assertForbidden();
        $this->actingAs($pj)->delete(route('tautan.destroy', $tautan))->assertForbidden();
    }

    public function test_tim_mutu_menambah_mengubah_dan_menghapus_tautan_tercatat_di_log(): void
    {
        $mutu = $this->buatAkun(['tim_mutu']);

        $this->actingAs($mutu)->post(route('tautan.store'), [
            'nama' => 'ASIK',
            'url' => 'https://asik.example.go.id',
            'kelompok_id' => Kelompok::where('kode', 'K2')->value('id'),
            'bagian' => 'Imunisasi',
            'aktif' => '1',
        ])->assertRedirect(route('tautan.index'));

        $tautan = Tautan::where('nama', 'ASIK')->firstOrFail();
        $this->assertTrue($tautan->aktif);

        $this->actingAs($mutu)->put(route('tautan.update', $tautan), [
            'nama' => 'ASIK (Aplikasi Sehat IndonesiaKu)',
            'url' => 'https://asik.example.go.id',
            'aktif' => '0',
        ])->assertRedirect(route('tautan.index'));

        $tautan->refresh();
        $this->assertFalse($tautan->aktif);
        $this->assertNull($tautan->kelompok_id);

        $this->actingAs($mutu)->delete(route('tautan.destroy', $tautan))->assertRedirect(route('tautan.index'));
        $this->assertDatabaseCount('tautan', 0);

        $this->assertSame(
            ['tambah', 'ubah', 'hapus'],
            LogAktivitas::where('objek', 'tautan')->orderBy('id')->pluck('aksi')->all()
        );
    }

    public function test_alamat_selain_http_https_ditolak(): void
    {
        $admin = $this->buatAkun(['admin']);

        foreach (['javascript:alert(1)', 'ftp://berkas.go.id', 'bukan alamat'] as $url) {
            $this->actingAs($admin)
                ->post(route('tautan.store'), ['nama' => 'Coba', 'url' => $url])
                ->assertSessionHasErrors('url');
        }

        $this->assertDatabaseCount('tautan', 0);
    }

    public function test_impor_tautan_aman_diulang_dan_tidak_menimpa_isian_aplikasi(): void
    {
        $berkas = tempnam(sys_get_temp_dir(), 'tautan');
        file_put_contents($berkas, json_encode([
            ['klaster' => 'K4', 'bagian' => 'TB', 'nama' => 'SITB', 'url' => 'https://sitb.example.go.id/app', 'tingkat' => 'pusat'],
            ['klaster' => 'ZZ', 'nama' => 'Tanpa klaster', 'url' => 'https://umum.example.go.id'],
            ['nama' => 'Berbahaya', 'url' => 'javascript:alert(1)'],
        ]));

        $this->artisan('ekinerja:impor-tautan', ['berkas' => $berkas])
            ->expectsOutputToContain('2 tautan baru, 0 sudah ada (tidak diubah), 1 dilewati')
            ->assertSuccessful();

        Tautan::where('nama', 'SITB')->update(['nama' => 'SITB 2024']);

        $this->artisan('ekinerja:impor-tautan', ['berkas' => $berkas])
            ->expectsOutputToContain('0 tautan baru, 2 sudah ada')
            ->assertSuccessful();

        $this->assertSame('SITB 2024', Tautan::where('url', 'https://sitb.example.go.id/app')->value('nama'));
        $this->assertNull(Tautan::where('nama', 'Tanpa klaster')->value('kelompok_id'));

        unlink($berkas);
    }
}
