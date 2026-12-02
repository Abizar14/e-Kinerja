<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alpine versi CSP hanya menerima nama properti dan nama method, bukan
 * tulisan JavaScript bebas. Kesalahan tulis tidak menimbulkan galat PHP,
 * jadi diperiksa di sini agar tombol dan laci menu tidak diam-diam mati.
 */
class KomponenAlpineTest extends TestCase
{
    use RefreshDatabase;

    /** Semua berkas Blade di resources/views. */
    private function berkasBlade(): array
    {
        $hasil = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        foreach ($iterator as $berkas) {
            if ($berkas->isFile() && str_ends_with($berkas->getFilename(), '.blade.php')) {
                $hasil[] = $berkas->getPathname();
            }
        }

        sort($hasil);

        return $hasil;
    }

    private function isiAppJs(): string
    {
        return (string) file_get_contents(resource_path('js/app.js'));
    }

    public function test_setiap_x_data_di_blade_sudah_terdaftar_di_app_js(): void
    {
        $appJs = $this->isiAppJs();
        $dipakai = [];

        foreach ($this->berkasBlade() as $berkas) {
            $isi = (string) file_get_contents($berkas);

            if (! preg_match_all('/x-data="([^"]*)"/', $isi, $cocok)) {
                continue;
            }

            foreach ($cocok[1] as $nama) {
                // Pada versi CSP, x-data hanya boleh berisi satu nama komponen.
                $this->assertMatchesRegularExpression(
                    '/^[a-zA-Z][a-zA-Z0-9]*$/',
                    $nama,
                    'Berkas '.basename($berkas).' memakai x-data="'.$nama.'". '
                    .'Alpine versi CSP hanya menerima nama komponen, bukan tulisan JavaScript.'
                );

                $this->assertStringContainsString(
                    "Alpine.data('".$nama."'",
                    $appJs,
                    'Komponen "'.$nama.'" dipakai di '.basename($berkas)
                    .' tetapi belum didaftarkan di resources/js/app.js.'
                );

                $dipakai[] = $nama;
            }
        }

        // Pastikan pemeriksaan ini benar-benar menemukan komponen.
        $this->assertNotEmpty($dipakai);
        $this->assertContains('sidebar', $dipakai);
        $this->assertContains('menuAkun', $dipakai);
        $this->assertContains('formIndikator', $dipakai);
    }

    public function test_setiap_komponen_yang_didaftarkan_punya_berkasnya(): void
    {
        $appJs = $this->isiAppJs();

        preg_match_all("/Alpine\.data\('([a-zA-Z0-9]+)'/", $appJs, $cocok);

        $this->assertNotEmpty($cocok[1]);

        foreach ($cocok[1] as $nama) {
            // sidebar -> sidebar.js, menuAkun -> menu-akun.js
            $berkas = strtolower(preg_replace('/([a-z0-9])([A-Z])/', '$1-$2', $nama) ?? $nama);

            $this->assertFileExists(
                resource_path('js/komponen/'.$berkas.'.js'),
                'Komponen "'.$nama.'" didaftarkan tetapi berkas '.$berkas.'.js tidak ada.'
            );
        }
    }

    public function test_atribut_alpine_hanya_memakai_nama_properti_atau_method(): void
    {
        foreach ($this->berkasBlade() as $berkas) {
            $isi = (string) file_get_contents($berkas);

            // x-bind:class, x-model, x-text, x-show hanya boleh berisi nama properti.
            preg_match_all('/x-(?:bind:class|model|text|show)="([^"]*)"/', $isi, $cocok);

            foreach ($cocok[1] as $ungkapan) {
                $this->assertMatchesRegularExpression(
                    '/^[a-zA-Z][a-zA-Z0-9.]*$/',
                    $ungkapan,
                    'Berkas '.basename($berkas).' memakai nilai "'.$ungkapan.'" '
                    .'yang tidak didukung Alpine versi CSP.'
                );
            }

            // x-on:... hanya boleh berisi nama method.
            preg_match_all('/x-on:[a-zA-Z.]+="([^"]*)"/', $isi, $cocokAksi);

            foreach ($cocokAksi[1] as $ungkapan) {
                $this->assertMatchesRegularExpression(
                    '/^[a-zA-Z][a-zA-Z0-9]*$/',
                    $ungkapan,
                    'Berkas '.basename($berkas).' memakai penanganan "'.$ungkapan.'" '
                    .'yang tidak didukung Alpine versi CSP.'
                );
            }
        }
    }

    public function test_kerangka_alpine_terpasang_di_halaman(): void
    {
        $this->seedDataUji();

        $beranda = $this->actingAs($this->buatAdmin())->get(route('beranda'))->assertOk();

        // Laci menu dan menu akun harus benar-benar terpasang di halaman.
        $beranda->assertSee('x-data="sidebar"', false);
        $beranda->assertSee('x-bind:class="kelasLaci"', false);
        $beranda->assertSee('x-data="menuAkun"', false);
        $beranda->assertSee('x-bind:class="kelasPanel"', false);
    }

    public function test_form_indikator_memasang_penanda_tipe_input(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->get(route('indikator.create'))
            ->assertOk()
            ->assertSee('x-data="formIndikator"', false)
            ->assertSee('data-peran="tipe"', false)
            ->assertSee('x-bind:class="kelasPembilang"', false)
            ->assertSee('x-bind:class="kelasSasaran"', false);
    }
}
