<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes data master pegawai dan aliasnya. */
class PegawaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cari_alias_kutilang_menemukan_setiana(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->get(route('pegawai.index', ['cari' => 'kutilang']))
            ->assertOk()
            ->assertSee('Setiana')
            ->assertDontSee('Nadia Rosselini');
    }

    public function test_cari_nama_dan_nip_juga_bekerja(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        Pegawai::query()->where('nama', 'Setiana')->update(['nip' => '198501012010012001']);

        $this->actingAs($admin)
            ->get(route('pegawai.index', ['cari' => 'rosselini']))
            ->assertOk()
            ->assertSee('Nadia Rosselini');

        $this->actingAs($admin)
            ->get(route('pegawai.index', ['cari' => '198501012010012001']))
            ->assertOk()
            ->assertSee('Setiana');
    }

    public function test_alias_milik_pegawai_lain_ditolak_dengan_menyebut_pemiliknya(): void
    {
        $this->seedDataUji();

        $nadia = Pegawai::query()->where('nama', 'Nadia Rosselini')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->from(route('pegawai.show', $nadia))
            ->post(route('pegawai.alias.tambah', $nadia), ['alias' => 'Setiana (Kutilang)'])
            ->assertRedirect(route('pegawai.show', $nadia))
            ->assertSessionHasErrors(['alias' => 'Alias ini sudah dipakai oleh Setiana.']);

        $this->assertSame(
            'Setiana',
            PegawaiAlias::pemilik('Setiana (Kutilang)')->nama
        );
    }

    public function test_alias_baru_tersimpan_dan_bisa_dicari(): void
    {
        $this->seedDataUji();

        $nadia = Pegawai::query()->where('nama', 'Nadia Rosselini')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->post(route('pegawai.alias.tambah', $nadia), ['alias' => 'Nadia (Merpati)'])
            ->assertSessionHasNoErrors();

        $this->assertSame($nadia->id, PegawaiAlias::pemilik('nadia (merpati)')->id);

        $this->actingAs($this->buatAdmin())
            ->get(route('pegawai.index', ['cari' => 'merpati']))
            ->assertOk()
            ->assertSee('Nadia Rosselini');
    }

    public function test_nip_yang_bukan_angka_ditolak(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('pegawai.store'), [
                'nama' => 'Pegawai Baru',
                'nip' => 'ABC123',
                'aktif' => '1',
            ])
            ->assertSessionHasErrors(['nip' => 'NIP hanya boleh berisi angka.']);

        $this->assertFalse(Pegawai::query()->where('nama', 'Pegawai Baru')->exists());
    }

    public function test_nama_berisi_script_ditampilkan_apa_adanya_bukan_dijalankan(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('pegawai.store'), [
                'nama' => '<script>alert(1)</script>',
                'aktif' => '1',
            ])
            ->assertSessionHasNoErrors();

        $pegawai = Pegawai::query()->where('nama', '<script>alert(1)</script>')->firstOrFail();

        $halaman = $this->actingAs($admin)->get(route('pegawai.show', $pegawai))->assertOk();

        $isi = $halaman->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $isi);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $isi);
    }

    public function test_pegawai_yang_dinonaktifkan_membuat_akunnya_ikut_nonaktif(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $petugas = $this->buatPetugas();

        $this->actingAs($admin)
            ->put(route('pegawai.update', $petugas->pegawai), [
                'nama' => $petugas->pegawai->nama,
                'aktif' => '0',
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse($petugas->pegawai->fresh()->aktif);
        $this->assertFalse($petugas->fresh()->aktif);
    }

    public function test_perubahan_pegawai_tercatat_di_log(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $pegawai = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($admin)->put(route('pegawai.update', $pegawai), [
            'nama' => 'Setiana',
            'profesi' => 'Bidan Koordinator',
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $log = LogAktivitas::query()
            ->where('objek', 'pegawai')
            ->where('objek_id', $pegawai->id)
            ->where('aksi', 'ubah')
            ->latest('id')
            ->firstOrFail();

        $detail = $log->detailArray();

        $this->assertSame('Bidan', $detail['profesi']['lama']);
        $this->assertSame('Bidan Koordinator', $detail['profesi']['baru']);
        $this->assertSame($admin->id, $log->user_id);
    }
}
