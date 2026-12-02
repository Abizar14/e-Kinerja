<?php

namespace Tests;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Jalankan seeder memakai berkas data uji di tests/Fixtures,
     * bukan data asli puskesmas.
     */
    protected function seedDataUji(): void
    {
        config(['ekinerja.berkas_data_awal' => base_path('tests/Fixtures/data_awal_uji.json')]);

        $this->seed();
    }

    /** Buat akun dengan peran tertentu, lengkap dengan pegawainya. */
    protected function buatAkun(array $peran, array $atributUser = [], array $atributPegawai = []): User
    {
        $nomor = User::query()->count() + Pegawai::query()->count() + 1;

        $pegawai = Pegawai::create([
            'nama' => $atributPegawai['nama'] ?? 'Pengguna Uji '.$nomor,
            'profesi' => $atributPegawai['profesi'] ?? 'Staf',
            'jabatan' => $atributPegawai['jabatan'] ?? null,
            'aktif' => $atributPegawai['aktif'] ?? true,
        ]);

        $akun = User::create([
            'pegawai_id' => $pegawai->id,
            'username' => $atributUser['username'] ?? 'uji'.$nomor,
            'password' => $atributUser['password'] ?? 'rahasia123',
            'harus_ganti_sandi' => $atributUser['harus_ganti_sandi'] ?? false,
            'aktif' => $atributUser['aktif'] ?? true,
        ]);

        $akun->aturPeran($peran);

        return $akun->fresh();
    }

    protected function buatAdmin(array $atributUser = []): User
    {
        return $this->buatAkun(['admin'], $atributUser);
    }

    protected function buatKapus(array $atributUser = []): User
    {
        return $this->buatAkun(['kapus'], $atributUser, ['jabatan' => 'Kepala Puskesmas']);
    }

    protected function buatPetugas(array $atributUser = []): User
    {
        return $this->buatAkun(['petugas'], $atributUser);
    }
}
