<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use App\Support\SandiSementara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes perintah php artisan ekinerja:install. */
class PerintahPasangTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_akun_admin_pertama(): void
    {
        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->assertSuccessful();

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->assertTrue($admin->aktif);
        $this->assertTrue($admin->harus_ganti_sandi);
        $this->assertSame(['admin'], $admin->peran());
        $this->assertNull($admin->pegawai_id);
    }

    public function test_menampilkan_kata_sandi_sekali_di_terminal(): void
    {
        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->expectsOutputToContain('Username    : admin')
            ->expectsOutputToContain('Kata sandi  : ')
            ->expectsOutputToContain('hanya ditampilkan sekali')
            ->assertSuccessful();
    }

    public function test_menolak_jalan_bila_tabel_users_sudah_berisi(): void
    {
        $this->buatAdmin(['username' => 'adminlama']);

        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->expectsOutputToContain('Tabel users sudah berisi')
            ->assertFailed();

        // Tidak ada akun "admin" baru yang dibuat.
        $this->assertFalse(User::query()->where('username', 'admin')->exists());
        $this->assertSame(1, User::query()->count());
    }

    public function test_pemasangan_tercatat_di_log(): void
    {
        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->assertSuccessful();

        $log = LogAktivitas::query()->where('aksi', 'pasang_aplikasi')->firstOrFail();

        $this->assertSame(['username' => 'admin'], $log->detailArray());
    }

    public function test_admin_pertama_dapat_masuk_lalu_wajib_ganti_sandi(): void
    {
        // Jalankan perintah dan ambil sandi dari keluarannya.
        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->assertSuccessful();

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // Sandi acak tidak diketahui tes, jadi disetel ulang untuk memeriksa alurnya.
        $admin->forceFill(['password' => 'sandiawal123'])->saveQuietly();

        $this->post(route('masuk'), ['username' => 'admin', 'password' => 'sandiawal123'])
            ->assertRedirect(route('beranda'));

        // Halaman lain tetap dialihkan ke ganti sandi.
        $this->get(route('beranda'))->assertRedirect(route('sandi.form'));
    }

    public function test_sandi_admin_pertama_disimpan_dalam_bentuk_hash(): void
    {
        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->assertSuccessful();

        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // Kata sandi tidak boleh tersimpan apa adanya.
        $this->assertStringStartsWith('$2y$', $admin->password);
        $this->assertSame(12, strlen(SandiSementara::panjang(12)));
    }

    /**
     * Kata sandi yang DICETAK perintah pasang harus benar-benar bisa dipakai masuk.
     *
     * Tes lama hanya memeriksa bahwa sandinya tersimpan dalam bentuk hash, jadi
     * seandainya sandi yang dicetak berbeda dengan yang disimpan, tidak ada yang
     * ketahuan. Di sini sandinya dibaca dari keluaran terminal, lalu dipakai login.
     */
    public function test_sandi_yang_dicetak_benar_benar_bisa_dipakai_masuk(): void
    {
        $this->artisan('ekinerja:install', ['--tanpa-migrasi' => true, '--tanpa-seed' => true])
            ->assertSuccessful()
            ->run();

        // Jalankan ulang lewat Artisan::call agar keluarannya bisa dibaca utuh.
        User::query()->forceDelete();

        \Illuminate\Support\Facades\Artisan::call('ekinerja:install', [
            '--tanpa-migrasi' => true,
            '--tanpa-seed' => true,
        ]);

        $keluaran = \Illuminate\Support\Facades\Artisan::output();

        preg_match('/Kata sandi\s*:\s*(\S+)/', $keluaran, $cocok);

        $this->assertNotEmpty($cocok, 'Perintah pasang tidak mencetak kata sandi. Keluaran: '.$keluaran);

        $sandi = $cocok[1];

        $this->assertSame(12, strlen($sandi), 'Kata sandi yang dicetak seharusnya 12 karakter.');

        // Inilah pemeriksaan yang penting: sandi cetakan cocok dengan yang disimpan.
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->assertTrue(
            \Illuminate\Support\Facades\Hash::check($sandi, $admin->password),
            'Kata sandi yang dicetak perintah pasang tidak cocok dengan yang tersimpan.'
        );

        // Dan benar-benar bisa dipakai masuk lewat formulir login.
        $this->post(route('masuk'), ['username' => 'admin', 'password' => $sandi])
            ->assertRedirect(route('beranda'));
    }
}
