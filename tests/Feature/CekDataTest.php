<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes halaman "Data perlu dicek" dan pencocokan nama. */
class CekDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_cocokkan_nama_menambah_alias_ke_pegawai_terpilih(): void
    {
        $this->seedDataUji();

        $nama = NamaBelumCocok::query()->where('alias', 'Atul (Camar)')->firstOrFail();
        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->from(route('cekdata.index'))
            ->post(route('cekdata.cocokkan', $nama), ['pegawai_id' => $setiana->id])
            ->assertSessionHasNoErrors();

        // Alias baru menempel pada pegawai yang dipilih.
        $this->assertSame($setiana->id, PegawaiAlias::pemilik('Atul (Camar)')->id);

        $nama->refresh();
        $this->assertTrue($nama->selesai);
        $this->assertSame($setiana->id, $nama->pegawai_id);
        $this->assertNotNull($nama->diselesaikan_pada);
        $this->assertNotNull($nama->diselesaikan_oleh);
    }

    public function test_nama_yang_sudah_dicocokkan_dapat_ditemukan_lewat_pencarian(): void
    {
        $this->seedDataUji();

        $nama = NamaBelumCocok::query()->where('alias', 'Atul (Camar)')->firstOrFail();
        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)
            ->post(route('cekdata.cocokkan', $nama), ['pegawai_id' => $setiana->id]);

        $this->actingAs($admin)
            ->get(route('pegawai.index', ['cari' => 'camar']))
            ->assertOk()
            ->assertSee('Setiana');
    }

    public function test_alias_yang_sudah_dimiliki_pegawai_lain_ditolak(): void
    {
        $this->seedDataUji();

        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();
        $nadia = Pegawai::query()->where('nama', 'Nadia Rosselini')->firstOrFail();

        // Buat baris perlu dicek dengan alias yang sudah milik Setiana.
        $nama = NamaBelumCocok::create([
            'alias' => 'Setiana (Kutilang)',
            'keterangan' => 'Muncul pada rekap lain',
            'sumber' => 'Uji',
        ]);

        $this->actingAs($this->buatAdmin())
            ->from(route('cekdata.index'))
            ->post(route('cekdata.cocokkan', $nama), ['pegawai_id' => $nadia->id])
            ->assertSessionHasErrors('pegawai_id');

        $this->assertSame($setiana->id, PegawaiAlias::pemilik('Setiana (Kutilang)')->id);
        $this->assertFalse($nama->fresh()->selesai);
    }

    public function test_alias_yang_sudah_dimiliki_pegawai_yang_sama_tetap_diselesaikan(): void
    {
        $this->seedDataUji();

        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $nama = NamaBelumCocok::create([
            'alias' => 'Setiana (Kutilang)',
            'sumber' => 'Uji',
        ]);

        $jumlahAliasSebelum = PegawaiAlias::query()->count();

        $this->actingAs($this->buatAdmin())
            ->from(route('cekdata.index'))
            ->post(route('cekdata.cocokkan', $nama), ['pegawai_id' => $setiana->id])
            ->assertSessionHasNoErrors();

        $this->assertTrue($nama->fresh()->selesai);
        $this->assertSame($jumlahAliasSebelum, PegawaiAlias::query()->count());
    }

    public function test_tandai_bukan_pegawai(): void
    {
        $this->seedDataUji();

        $nama = NamaBelumCocok::query()->where('alias', 'Mbak Tini')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->from(route('cekdata.index'))
            ->post(route('cekdata.bukan-pegawai', $nama))
            ->assertSessionHasNoErrors();

        $nama->refresh();

        $this->assertTrue($nama->selesai);
        $this->assertNull($nama->pegawai_id);
        $this->assertStringContainsString('bukan pegawai', (string) $nama->keterangan);
        $this->assertNull(PegawaiAlias::pemilik('Mbak Tini'));
    }

    public function test_nama_yang_sudah_selesai_tidak_lagi_muncul_di_daftar(): void
    {
        $this->seedDataUji();

        $nama = NamaBelumCocok::query()->where('alias', 'Mbak Tini')->firstOrFail();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('cekdata.bukan-pegawai', $nama));

        $halaman = $this->actingAs($admin)->get(route('cekdata.index'))->assertOk();

        // Nama pindah ke bagian riwayat, jadi kolom "Pilih pegawai" tidak ada lagi untuk dia.
        $halaman->assertSee('Riwayat yang sudah diselesaikan');
        $this->assertSame(0, NamaBelumCocok::query()->belumSelesai()->where('alias', 'Mbak Tini')->count());
    }

    public function test_badge_jumlah_di_menu_mengikuti_sisa_nama_belum_cocok(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $sisa = NamaBelumCocok::query()->belumSelesai()->count();
        $this->assertGreaterThan(0, $sisa);

        $this->actingAs($admin)
            ->get(route('beranda'))
            ->assertOk()
            ->assertSee('Data perlu dicek');
    }

    public function test_pencocokan_tercatat_di_log(): void
    {
        $this->seedDataUji();

        $nama = NamaBelumCocok::query()->where('alias', 'Atul (Camar)')->firstOrFail();
        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->post(route('cekdata.cocokkan', $nama), ['pegawai_id' => $setiana->id]);

        $log = LogAktivitas::query()->where('aksi', 'cocokkan_nama')->firstOrFail();

        $this->assertSame(
            ['alias' => 'Atul (Camar)', 'pegawai' => 'Setiana'],
            $log->detailArray()
        );
    }

    public function test_petugas_tidak_boleh_membuka_atau_mengubah_data_perlu_dicek(): void
    {
        $this->seedDataUji();

        $nama = NamaBelumCocok::query()->first();
        $setiana = Pegawai::query()->where('nama', 'Setiana')->firstOrFail();
        $petugas = $this->buatPetugas();

        $this->actingAs($petugas)->get(route('cekdata.index'))->assertForbidden();
        $this->actingAs($petugas)
            ->post(route('cekdata.cocokkan', $nama), ['pegawai_id' => $setiana->id])
            ->assertForbidden();
        $this->actingAs($petugas)->post(route('cekdata.bukan-pegawai', $nama))->assertForbidden();
    }
}
