<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Tes pembuatan akun massal untuk pegawai aktif yang belum punya akun. */
class AkunMassalTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_pegawai_aktif_mendapat_akun(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $jumlahPegawaiTanpaAkun = Pegawai::query()->aktif()->whereDoesntHave('user')->count();
        $this->assertSame(5, $jumlahPegawaiTanpaAkun);

        $this->actingAs($admin)
            ->post(route('pegawai.akun-massal.buat'))
            ->assertRedirect(route('pegawai.akun-massal.hasil'));

        $this->assertSame(0, Pegawai::query()->aktif()->whereDoesntHave('user')->count());

        // Lima akun pegawai ditambah satu akun admin penguji.
        $this->assertSame(6, User::query()->count());
    }

    public function test_semua_akun_baru_mendapat_peran_petugas(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())->post(route('pegawai.akun-massal.buat'));

        // Hanya akun hasil pembuatan massal yang diperiksa, bukan akun admin penguji.
        $hasil = session('sandi_massal');

        $this->assertCount(5, $hasil);

        foreach ($hasil as $baris) {
            $akun = User::query()->where('username', $baris['username'])->firstOrFail();

            $this->assertContains(
                'petugas',
                $akun->peran(),
                'Akun '.$baris['username'].' seharusnya mendapat peran petugas.'
            );
        }
    }

    public function test_kepala_puskesmas_mendapat_peran_kapus(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())->post(route('pegawai.akun-massal.buat'));

        $kepala = Pegawai::query()->where('jabatan', 'Kepala Puskesmas')->firstOrFail();

        $this->assertNotNull($kepala->user);
        $this->assertContains('kapus', $kepala->user->peran());
        $this->assertContains('petugas', $kepala->user->peran());
    }

    public function test_pj_indikator_tahun_aktif_mendapat_peran_pj_program(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())->post(route('pegawai.akun-massal.buat'));

        $idPj = DB::table('indikator_pj')
            ->join('indikator', 'indikator.id', '=', 'indikator_pj.indikator_id')
            ->where('indikator.tahun', 2026)
            ->pluck('indikator_pj.pegawai_id')
            ->unique();

        $this->assertGreaterThan(0, $idPj->count());

        foreach (Pegawai::query()->whereIn('id', $idPj)->get() as $pegawai) {
            $this->assertContains(
                'pj_program',
                $pegawai->user->peran(),
                'PJ indikator '.$pegawai->nama.' seharusnya mendapat peran pj_program.'
            );
        }

        // Pegawai yang bukan PJ indikator tidak mendapat peran pj_program.
        $bukanPj = Pegawai::query()->aktif()->whereNotIn('id', $idPj)->first();

        if ($bukanPj && $bukanPj->user) {
            $this->assertNotContains('pj_program', $bukanPj->user->peran());
        }
    }

    public function test_username_diambil_dua_kata_pertama_tanpa_gelar(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())->post(route('pegawai.akun-massal.buat'));

        $anisha = Pegawai::query()->where('nama', 'Anisha Sagita')->firstOrFail();
        $hendra = Pegawai::query()->where('nama', 'Hendra Wijaya')->firstOrFail();
        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->assertSame('anisha.sagita', $anisha->user->username);
        $this->assertSame('hendra.wijaya', $hendra->user->username);
        $this->assertSame('setiana', $setiana->user->username);
    }

    public function test_kata_sandi_sementara_ditampilkan_sekali_dan_dapat_dipakai(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('pegawai.akun-massal.buat'))
            ->assertSessionHas('sandi_massal');

        $hasil = session('sandi_massal');

        $this->assertCount(5, $hasil);

        foreach ($hasil as $baris) {
            $this->assertMatchesRegularExpression('/^[a-z]{4}-[0-9]{4}$/', $baris['sandi']);

            $akun = User::query()->where('username', $baris['username'])->firstOrFail();

            $this->assertTrue(Hash::check($baris['sandi'], $akun->password));
            $this->assertTrue($akun->harus_ganti_sandi);
        }

        // Kunjungan pertama ke halaman hasil masih menampilkan daftarnya.
        $this->actingAs($admin)
            ->get(route('pegawai.akun-massal.hasil'))
            ->assertOk()
            ->assertSee('Daftar akun baru');

        // Dibuka ulang, daftar sudah hilang karena hanya ditampilkan sekali.
        $this->actingAs($admin)
            ->get(route('pegawai.akun-massal.hasil'))
            ->assertOk()
            ->assertSee('Daftar kata sandi sudah tidak tersedia');
    }

    public function test_pegawai_nonaktif_tidak_dibuatkan_akun(): void
    {
        $this->seedDataUji();

        Pegawai::query()->where('nama', 'Setiana')->update(['aktif' => false]);

        $this->actingAs($this->buatAdmin())->post(route('pegawai.akun-massal.buat'));

        $this->assertNull(Pegawai::query()->where('nama', 'Setiana')->firstOrFail()->user);
    }

    public function test_menjalankan_dua_kali_tidak_menggandakan_akun(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('pegawai.akun-massal.buat'));
        $jumlah = User::query()->count();

        $this->actingAs($admin)
            ->post(route('pegawai.akun-massal.buat'))
            ->assertRedirect(route('pegawai.index'));

        $this->assertSame($jumlah, User::query()->count());
    }

    public function test_petugas_tidak_boleh_membuat_akun_massal(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatPetugas())->get(route('pegawai.akun-massal'))->assertForbidden();
        $this->actingAs($this->buatPetugas())->post(route('pegawai.akun-massal.buat'))->assertForbidden();
    }
}
