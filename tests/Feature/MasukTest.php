<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Tes masuk aplikasi, pesan kesalahan, dan penguncian akun. */
class MasukTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_yang_benar_dapat_masuk(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123']);

        $this->post(route('masuk'), ['username' => 'setiana', 'password' => 'rahasia123'])
            ->assertRedirect(route('beranda'));

        $this->assertTrue(Auth::check());
        $this->assertSame($akun->id, Auth::id());
        $this->assertNotNull($akun->fresh()->login_terakhir);
    }

    public function test_username_tidak_membedakan_huruf_besar_kecil(): void
    {
        $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123']);

        $this->post(route('masuk'), ['username' => '  SETIANA ', 'password' => 'rahasia123'])
            ->assertRedirect(route('beranda'));

        $this->assertTrue(Auth::check());
    }

    public function test_pesan_kesalahan_sama_untuk_username_tidak_ada_dan_sandi_salah(): void
    {
        $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123']);

        $sandiSalah = $this->from(route('masuk'))
            ->post(route('masuk'), ['username' => 'setiana', 'password' => 'salahsekali1'])
            ->assertSessionHasErrors('username');

        $usernameTidakAda = $this->from(route('masuk'))
            ->post(route('masuk'), ['username' => 'tidakada', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');

        $pesanA = session('errors')->first('username');

        $this->assertSame('Username atau kata sandi salah.', $pesanA);

        // Kedua tanggapan sama-sama diarahkan kembali ke halaman masuk.
        $sandiSalah->assertRedirect(route('masuk'));
        $usernameTidakAda->assertRedirect(route('masuk'));
        $this->assertFalse(Auth::check());
    }

    public function test_lima_kali_salah_sandi_membuat_akun_terkunci(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123']);

        for ($ke = 1; $ke <= 5; $ke++) {
            $this->post(route('masuk'), ['username' => 'setiana', 'password' => 'salah'.$ke])
                ->assertSessionHasErrors('username');
        }

        $akun->refresh();
        $this->assertTrue($akun->terkunci());

        // Sandi yang benar pun tetap ditolak selama masa kunci.
        $this->from(route('masuk'))
            ->post(route('masuk'), ['username' => 'setiana', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');

        $this->assertFalse(Auth::check());
        $this->assertStringContainsString('Akun terkunci', session('errors')->first('username'));
    }

    public function test_penguncian_akun_tercatat_di_log(): void
    {
        $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123']);

        for ($ke = 1; $ke <= 5; $ke++) {
            $this->post(route('masuk'), ['username' => 'setiana', 'password' => 'salah'.$ke]);
        }

        $this->assertSame(4, LogAktivitas::query()->where('aksi', 'login_gagal')->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'akun_terkunci')->count());
    }

    public function test_kunci_hilang_setelah_masa_kunci_lewat(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123']);

        $akun->forceFill(['kunci_sampai' => now()->subMinute()])->saveQuietly();

        $this->post(route('masuk'), ['username' => 'setiana', 'password' => 'rahasia123'])
            ->assertRedirect(route('beranda'));

        $this->assertTrue(Auth::check());
        $this->assertNull($akun->fresh()->kunci_sampai);
    }

    public function test_akun_nonaktif_tidak_dapat_masuk(): void
    {
        $this->buatPetugas(['username' => 'setiana', 'password' => 'rahasia123', 'aktif' => false]);

        $this->from(route('masuk'))
            ->post(route('masuk'), ['username' => 'setiana', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['username' => 'Akun Anda sudah dinonaktifkan. Hubungi Admin.']);

        $this->assertFalse(Auth::check());
    }

    public function test_akun_yang_dinonaktifkan_saat_sudah_masuk_langsung_dikeluarkan(): void
    {
        $akun = $this->buatPetugas();

        $this->actingAs($akun)->get(route('beranda'))->assertOk();

        $akun->forceFill(['aktif' => false])->saveQuietly();

        $this->actingAs($akun)->get(route('beranda'))->assertRedirect(route('masuk'));
    }

    public function test_keluar_mengakhiri_sesi(): void
    {
        $akun = $this->buatPetugas();

        $this->actingAs($akun)
            ->post(route('keluar'))
            ->assertRedirect(route('masuk'));

        $this->assertFalse(Auth::check());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'keluar')->count());
    }

    public function test_tidak_ada_halaman_daftar_akun_sendiri(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();

        $this->assertNull(app('router')->getRoutes()->getByName('register'));
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('beranda'))->assertRedirect(route('masuk'));
        $this->get(route('pegawai.index'))->assertRedirect(route('masuk'));
        $this->get(route('pengaturan.edit'))->assertRedirect(route('masuk'));
    }

    public function test_sesi_berakhir_setelah_tiga_puluh_menit_tidak_aktif(): void
    {
        $this->assertSame(30, (int) config('session.lifetime'));
        $this->assertFalse((bool) config('session.expire_on_close'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_jumlah_akun_sesuai_setelah_dibuat(): void
    {
        $this->buatAdmin();
        $this->buatKapus();

        $this->assertSame(2, User::query()->count());
        $this->assertSame(1, User::jumlahAdminAktif());
    }
}
