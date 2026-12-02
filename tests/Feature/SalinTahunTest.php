<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\LogAktivitas;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes penyalinan indikator dari satu tahun ke tahun berikutnya. */
class SalinTahunTest extends TestCase
{
    use RefreshDatabase;

    public function test_salin_2026_ke_2027_menghasilkan_jumlah_yang_sama(): void
    {
        $this->seedDataUji();

        $jumlah2026 = Indikator::query()->tahun(2026)->where('aktif', true)->count();
        $this->assertGreaterThan(0, $jumlah2026);

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027])
            ->assertRedirect(route('indikator.index', ['tahun' => 2027]))
            ->assertSessionHasNoErrors();

        $this->assertSame($jumlah2026, Indikator::query()->tahun(2027)->count());
    }

    public function test_semua_hasil_salinan_berstatus_draf_dengan_sasaran_kosong(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        foreach (Indikator::query()->tahun(2027)->get() as $indikator) {
            $this->assertSame('draf', $indikator->status, $indikator->kode.' harus berstatus draf.');
            $this->assertNull($indikator->ditetapkan_oleh);
            $this->assertNull($indikator->ditetapkan_pada);
            $this->assertNull($indikator->sasaran_riil, $indikator->kode.' sasaran riil harus kosong.');
            $this->assertNull($indikator->sasaran_dkk, $indikator->kode.' sasaran DKK harus kosong.');
        }

        // Pastikan sasaran tahun sumber memang terisi, agar tes ini bermakna.
        $this->assertNotNull(
            Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->value('sasaran_dkk')
        );
    }

    public function test_label_ikut_tersalin(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        $lama = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();
        $baru = Indikator::query()->where(['tahun' => 2027, 'kode' => 'SPM-01'])->firstOrFail();

        $this->assertEqualsCanonicalizing($lama->daftarLabel(), $baru->daftarLabel());
        $this->assertEqualsCanonicalizing(['SPM', 'PKP'], $baru->daftarLabel());
    }

    public function test_pj_yang_masih_aktif_ikut_tersalin(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        $baru = Indikator::query()->where(['tahun' => 2027, 'kode' => 'MUT-K1-03'])->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['Ni Ketut Asri Hartini', 'Nadia Rosselini'],
            $baru->pj->pluck('nama')->all()
        );
    }

    public function test_pj_yang_sudah_nonaktif_tidak_ikut_tersalin(): void
    {
        $this->seedDataUji();

        Pegawai::query()->where('nama', 'Nadia Rosselini')->update(['aktif' => false]);

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        $baru = Indikator::query()->where(['tahun' => 2027, 'kode' => 'MUT-K1-03'])->firstOrFail();

        $this->assertSame(['Ni Ketut Asri Hartini'], $baru->pj->pluck('nama')->all());
    }

    public function test_kode_yang_sudah_ada_di_tahun_tujuan_dilewati(): void
    {
        $this->seedDataUji();

        // Siapkan satu indikator 2027 dengan kode yang sama.
        Indikator::create([
            'tahun' => 2027,
            'kode' => 'SPM-01',
            'nama' => 'Versi 2027 yang sudah dibuat manual',
            'tipe_input' => 'kumulatif_sasaran',
            'target' => 95,
            'operator' => '>=',
            'status' => 'ditetapkan',
            'aktif' => true,
        ]);

        $this->actingAs($this->buatAdmin())
            ->from(route('indikator.salin-tahun'))
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        $spm01 = Indikator::query()->where(['tahun' => 2027, 'kode' => 'SPM-01'])->firstOrFail();

        // Data lama tidak tertimpa.
        $this->assertSame('Versi 2027 yang sudah dibuat manual', $spm01->nama);
        $this->assertSame('ditetapkan', $spm01->status);
        $this->assertSame(1, Indikator::query()->where(['tahun' => 2027, 'kode' => 'SPM-01'])->count());
        $this->assertStringContainsString('SPM-01', (string) session('peringatan'));
    }

    public function test_indikator_nonaktif_tidak_disalin(): void
    {
        $this->seedDataUji();

        Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->update(['aktif' => false]);

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        $this->assertFalse(Indikator::query()->where(['tahun' => 2027, 'kode' => 'SPM-01'])->exists());
    }

    public function test_tahun_sumber_tanpa_indikator_ditolak(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('indikator.salin-tahun'))
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2019, 'ke' => 2027])
            ->assertSessionHasErrors('dari');

        $this->assertSame(0, Indikator::query()->tahun(2027)->count());
    }

    public function test_tahun_tujuan_harus_berbeda_dari_tahun_sumber(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('indikator.salin-tahun'))
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2026])
            ->assertSessionHasErrors(['ke' => 'Tahun tujuan harus berbeda dari tahun sumber.']);
    }

    public function test_hanya_admin_yang_boleh_menyalin_tahun(): void
    {
        $this->seedDataUji();

        foreach (['kapus', 'tim_mutu', 'petugas', 'dinkes'] as $peran) {
            $akun = $this->buatAkun([$peran]);

            $this->actingAs($akun)->get(route('indikator.salin-tahun'))->assertForbidden();
            $this->actingAs($akun)
                ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027])
                ->assertForbidden();
        }

        $this->assertSame(0, Indikator::query()->tahun(2027)->count());
    }

    public function test_penyalinan_tercatat_di_log(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.salin-tahun.jalan'), ['dari' => 2026, 'ke' => 2027]);

        $detail = LogAktivitas::query()->where('aksi', 'salin_tahun')->firstOrFail()->detailArray();

        $this->assertSame(2026, $detail['dari']);
        $this->assertSame(2027, $detail['ke']);
        $this->assertGreaterThan(0, $detail['disalin']);
    }
}
