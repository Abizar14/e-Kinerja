<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Tes header keamanan, CSRF, dan pelolosan tulisan di Blade. */
class KeamananTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_keamanan_terpasang_di_halaman_masuk(): void
    {
        $tanggapan = $this->get(route('masuk'))->assertOk();

        $csp = $tanggapan->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("img-src 'self' data:", $csp);
        $this->assertStringContainsString("style-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("font-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);

        $this->assertSame('DENY', $tanggapan->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $tanggapan->headers->get('X-Content-Type-Options'));
        $this->assertSame('same-origin', $tanggapan->headers->get('Referrer-Policy'));
        $this->assertSame('noindex, nofollow', $tanggapan->headers->get('X-Robots-Tag'));
    }

    public function test_header_keamanan_terpasang_di_halaman_setelah_masuk(): void
    {
        $this->seedDataUji();

        $tanggapan = $this->actingAs($this->buatAdmin())->get(route('beranda'))->assertOk();

        $this->assertStringContainsString("default-src 'self'", $tanggapan->headers->get('Content-Security-Policy'));
        $this->assertSame('DENY', $tanggapan->headers->get('X-Frame-Options'));
    }

    public function test_meta_robots_noindex_ada_di_halaman(): void
    {
        $this->seedDataUji();

        $this->get(route('masuk'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->actingAs($this->buatAdmin())
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_tidak_ada_style_atau_script_sebaris_yang_melanggar_csp(): void
    {
        $this->seedDataUji();

        $isi = $this->actingAs($this->buatAdmin())->get(route('beranda'))->assertOk()->getContent();

        // CSP hanya mengizinkan 'self', jadi tidak boleh ada <style>, <script> sebaris,
        // maupun atribut style="..." pada markah HTML.
        $this->assertDoesNotMatchRegularExpression('/<style[\s>]/i', $isi);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=\s*"/i', $isi);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $isi);
    }

    public function test_berkas_js_dan_css_dilayani_dari_asal_sendiri(): void
    {
        $this->seedDataUji();

        $isi = $this->actingAs($this->buatAdmin())->get(route('beranda'))->assertOk()->getContent();

        // Tidak boleh memanggil CDN mana pun.
        $this->assertStringNotContainsString('https://cdn', $isi);
        $this->assertStringNotContainsString('fonts.googleapis.com', $isi);
        $this->assertStringNotContainsString('unpkg.com', $isi);
        $this->assertStringContainsString('/build/assets/', $isi);
    }

    public function test_post_tanpa_csrf_ditolak(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        // Di lingkungan pengujian Laravel melewati pemeriksaan CSRF.
        // Lingkungan diubah sementara agar pemeriksaannya benar-benar jalan.
        $this->app['env'] = 'production';

        $this->actingAs($admin)
            ->post(route('pegawai.alias.tambah', $pegawai), ['alias' => 'Tanpa Token'])
            // Token CSRF salah tidak lagi menampilkan halaman 419, tetapi
            // dikembalikan dengan peringatan; datanya tetap tidak tersimpan.
            ->assertRedirect()
            ->assertSessionHas('peringatan');

        $this->app['env'] = 'testing';

        $this->assertNull(PegawaiAlias::pemilik('Tanpa Token'));
    }

    public function test_post_dengan_csrf_diterima(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->app['env'] = 'production';

        $this->actingAs($admin)
            ->withSession(['_token' => 'token-uji'])
            ->post(route('pegawai.alias.tambah', $pegawai), [
                '_token' => 'token-uji',
                'alias' => 'Dengan Token',
            ])
            ->assertSessionHasNoErrors();

        $this->app['env'] = 'testing';

        $this->assertSame($pegawai->id, PegawaiAlias::pemilik('Dengan Token')->id);
    }

    public function test_setiap_form_memuat_token_csrf(): void
    {
        $this->seedDataUji();

        $this->get(route('masuk'))->assertOk()->assertSee('name="_token"', false);

        $this->actingAs($this->buatAdmin())
            ->get(route('pengaturan.edit'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_semua_rute_web_wajib_login_kecuali_halaman_masuk(): void
    {
        $dikecualikan = ['masuk', 'generated::', 'sanctum.', 'ignition.', 'storage.'];

        foreach (Route::getRoutes() as $rute) {
            $nama = (string) $rute->getName();
            $middleware = $rute->gatherMiddleware();

            if (! in_array('web', $rute->middleware(), true) && ! in_array('web', $middleware, true)) {
                continue;
            }

            foreach ($dikecualikan as $awalan) {
                if ($nama === 'masuk' || str_starts_with($nama, $awalan)) {
                    continue 2;
                }
            }

            // Rute POST masuk tidak bernama dan memakai middleware guest.
            if (in_array('guest', $middleware, true)) {
                continue;
            }

            $this->assertContains(
                'auth',
                $middleware,
                'Rute '.($nama !== '' ? $nama : $rute->uri()).' seharusnya wajib login.'
            );
        }
    }

    public function test_tidak_ada_tampilan_blade_yang_memakai_tulisan_tak_terlolos(): void
    {
        $berkas = glob(resource_path('views').'/{,*/,*/*/}*.blade.php', GLOB_BRACE) ?: [];

        $this->assertNotEmpty($berkas);

        foreach ($berkas as $satu) {
            $isi = (string) file_get_contents($satu);

            // Satu-satunya yang boleh memakai {!! !!} adalah komponen ikon,
            // yang mengeluarkan gambar SVG dari daftar tetap di dalam berkasnya
            // sendiri. Tidak ada data pengguna yang lewat di situ.
            if (preg_match_all('/\{!!(.+?)!!\}/s', $isi, $cocok)) {
                // Daftar putih ditulis apa adanya, bukan pola, supaya mudah dibaca.
                $diizinkan = ['$bentuk[$nama] ?? $bentuk[\'info\']'];

                foreach ($cocok[1] as $ungkapan) {
                    $this->assertContains(
                        trim($ungkapan),
                        $diizinkan,
                        'Berkas '.basename($satu).' memakai {!! !!} pada '.trim($ungkapan)
                    );
                }
            }
        }
    }
}
