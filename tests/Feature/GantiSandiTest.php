<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Tes kewajiban ganti sandi dan aturan kata sandi. */
class GantiSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_pertama_dipaksa_ganti_sandi(): void
    {
        $akun = $this->buatPetugas([
            'username' => 'setiana',
            'password' => 'sementara1',
            'harus_ganti_sandi' => true,
        ]);

        // Halaman lain dialihkan ke halaman ganti sandi.
        $this->actingAs($akun)->get(route('beranda'))->assertRedirect(route('sandi.form'));
        $this->actingAs($akun)->get(route('pegawai.index'))->assertRedirect(route('sandi.form'));

        // Halaman ganti sandi sendiri tetap boleh dibuka.
        $this->actingAs($akun)->get(route('sandi.form'))->assertOk()->assertSee('Ganti kata sandi');
    }

    public function test_setelah_ganti_sandi_halaman_lain_terbuka(): void
    {
        $akun = $this->buatPetugas([
            'username' => 'setiana',
            'password' => 'sementara1',
            'harus_ganti_sandi' => true,
        ]);

        $this->actingAs($akun)
            ->post(route('sandi.simpan'), [
                'sandi_lama' => 'sementara1',
                'sandi_baru' => 'kinerja2026',
                'sandi_baru_confirmation' => 'kinerja2026',
            ])
            ->assertRedirect(route('beranda'))
            ->assertSessionHasNoErrors();

        $akun->refresh();

        $this->assertFalse($akun->harus_ganti_sandi);
        $this->assertTrue(Hash::check('kinerja2026', $akun->password));

        $this->actingAs($akun)->get(route('beranda'))->assertOk();
    }

    public function test_sandi_kurang_dari_delapan_karakter_ditolak(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        $this->actingAs($akun)
            ->from(route('sandi.form'))
            ->post(route('sandi.simpan'), [
                'sandi_lama' => 'sementara1',
                'sandi_baru' => 'abc123',
                'sandi_baru_confirmation' => 'abc123',
            ])
            ->assertSessionHasErrors(['sandi_baru' => 'Kata sandi baru minimal 8 karakter.']);

        $this->assertTrue(Hash::check('sementara1', $akun->fresh()->password));
    }

    public function test_sandi_yang_memuat_username_ditolak(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        $this->actingAs($akun)
            ->from(route('sandi.form'))
            ->post(route('sandi.simpan'), [
                'sandi_lama' => 'sementara1',
                'sandi_baru' => 'setiana2026',
                'sandi_baru_confirmation' => 'setiana2026',
            ])
            ->assertSessionHasErrors(['sandi_baru' => 'Kata sandi baru tidak boleh memuat username Anda.']);

        $this->assertTrue(Hash::check('sementara1', $akun->fresh()->password));
    }

    public function test_sandi_tanpa_angka_atau_tanpa_huruf_ditolak(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        foreach (['hanyahurufsaja', '12345678901'] as $sandi) {
            $this->actingAs($akun)
                ->from(route('sandi.form'))
                ->post(route('sandi.simpan'), [
                    'sandi_lama' => 'sementara1',
                    'sandi_baru' => $sandi,
                    'sandi_baru_confirmation' => $sandi,
                ])
                ->assertSessionHasErrors(['sandi_baru' => 'Kata sandi baru harus berisi huruf dan angka.']);
        }
    }

    public function test_sandi_baru_tidak_boleh_sama_dengan_sandi_lama(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        $this->actingAs($akun)
            ->from(route('sandi.form'))
            ->post(route('sandi.simpan'), [
                'sandi_lama' => 'sementara1',
                'sandi_baru' => 'sementara1',
                'sandi_baru_confirmation' => 'sementara1',
            ])
            ->assertSessionHasErrors(['sandi_baru' => 'Kata sandi baru harus berbeda dari kata sandi lama.']);
    }

    public function test_sandi_lama_yang_salah_ditolak(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        $this->actingAs($akun)
            ->from(route('sandi.form'))
            ->post(route('sandi.simpan'), [
                'sandi_lama' => 'bukansandinya1',
                'sandi_baru' => 'kinerja2026',
                'sandi_baru_confirmation' => 'kinerja2026',
            ])
            ->assertSessionHasErrors(['sandi_lama' => 'Kata sandi lama tidak sesuai.']);
    }

    public function test_ulangan_sandi_yang_berbeda_ditolak(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        $this->actingAs($akun)
            ->from(route('sandi.form'))
            ->post(route('sandi.simpan'), [
                'sandi_lama' => 'sementara1',
                'sandi_baru' => 'kinerja2026',
                'sandi_baru_confirmation' => 'kinerja2027',
            ])
            ->assertSessionHasErrors('sandi_baru');
    }

    public function test_log_ganti_sandi_tidak_memuat_kata_sandi(): void
    {
        $akun = $this->buatPetugas(['username' => 'setiana', 'password' => 'sementara1']);

        $this->actingAs($akun)->post(route('sandi.simpan'), [
            'sandi_lama' => 'sementara1',
            'sandi_baru' => 'kinerja2026',
            'sandi_baru_confirmation' => 'kinerja2026',
        ])->assertSessionHasNoErrors();

        $log = LogAktivitas::query()->where('aksi', 'ganti_sandi')->firstOrFail();

        $this->assertStringNotContainsString('kinerja2026', (string) $log->detail);
        $this->assertStringNotContainsString('sementara1', (string) $log->detail);
        $this->assertSame(['username' => 'setiana'], $log->detailArray());
    }

    public function test_reset_sandi_oleh_admin_memaksa_ganti_sandi_lagi(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $petugas = $this->buatPetugas(['username' => 'setiana', 'harus_ganti_sandi' => false]);

        $this->actingAs($admin)
            ->from(route('pegawai.show', $petugas->pegawai))
            ->post(route('akun.reset-sandi', $petugas))
            ->assertSessionHas('sandi_sekali');

        $sandi = session('sandi_sekali')[0]['sandi'];

        $this->assertMatchesRegularExpression('/^[a-z]{4}-[0-9]{4}$/', $sandi);
        $this->assertTrue($petugas->fresh()->harus_ganti_sandi);
        $this->assertTrue(Hash::check($sandi, $petugas->fresh()->password));
    }
}
