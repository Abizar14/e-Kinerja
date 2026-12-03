<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes penyimpanan indikator, termasuk pembacaan angka gaya Indonesia. */
class IndikatorTest extends TestCase
{
    use RefreshDatabase;

    private function isiForm(array $ubah = []): array
    {
        return array_merge([
            'tahun' => 2026,
            'kode' => 'UJI-01',
            'nama' => 'Indikator uji',
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => '80',
            'operator' => '>=',
            'label' => ['MUTU'],
            'aktif' => '1',
        ], $ubah);
    }

    public function test_indikator_baru_selalu_berstatus_draf(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.store'), $this->isiForm())
            ->assertSessionHasNoErrors();

        $indikator = Indikator::query()->where('kode', 'UJI-01')->firstOrFail();

        $this->assertSame('draf', $indikator->status);
        $this->assertSame(['MUTU'], $indikator->daftarLabel());
    }

    public function test_sifat_data_kumulatif_tersimpan_dan_bawaannya_bulanan(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('indikator.store'), $this->isiForm())->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->post(route('indikator.store'), $this->isiForm(['kode' => 'UJI-02', 'sifat' => 'kumulatif']))
            ->assertSessionHasNoErrors();

        $this->assertSame('bulanan', Indikator::query()->where('kode', 'UJI-01')->value('sifat'));
        $this->assertSame('kumulatif', Indikator::query()->where('kode', 'UJI-02')->value('sifat'));

        $this->actingAs($admin)
            ->post(route('indikator.store'), $this->isiForm(['kode' => 'UJI-03', 'sifat' => 'acak']))
            ->assertSessionHasErrors('sifat');
    }

    public function test_capaian_di_atas_seratus_persen_muncul_di_data_perlu_dicek(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('indikator.store'), $this->isiForm())->assertSessionHasNoErrors();
        $indikator = Indikator::query()->where('kode', 'UJI-01')->firstOrFail();
        \App\Models\Capaian::create(['indikator_id' => $indikator->id, 'bulan' => 2, 'nilai' => 166, 'status' => 'terkirim']);

        $this->actingAs($admin)->get(route('cekdata.index'))
            ->assertOk()
            ->assertSee('Capaian di atas 100%')
            ->assertSee('UJI-01');
    }

    public function test_kode_indikator_ganda_dalam_satu_tahun_ditolak(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('indikator.store'), $this->isiForm())
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->from(route('indikator.create'))
            ->post(route('indikator.store'), $this->isiForm())
            ->assertSessionHasErrors(['kode' => 'Kode indikator ini sudah dipakai pada tahun yang sama.']);

        $this->assertSame(1, Indikator::query()->where('kode', 'UJI-01')->count());
    }

    public function test_kode_sama_pada_tahun_berbeda_diperbolehkan(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post(route('indikator.store'), $this->isiForm(['tahun' => 2026]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('indikator.store'), $this->isiForm(['tahun' => 2027]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Indikator::query()->where('kode', 'UJI-01')->count());
    }

    public function test_target_gaya_indonesia_tersimpan_sebagai_angka(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.store'), $this->isiForm(['target' => '85,5']))
            ->assertSessionHasNoErrors();

        $this->assertSame(85.5, Indikator::query()->where('kode', 'UJI-01')->firstOrFail()->target);
    }

    public function test_sasaran_gaya_indonesia_tersimpan_sebagai_angka(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.store'), $this->isiForm([
                'kode' => 'UJI-KUM',
                'tipe_input' => 'kumulatif_sasaran',
                'satuan' => 'orang',
                'target' => '100',
                'sasaran_riil' => '19.800',
                'sasaran_dkk' => '20.195',
            ]))
            ->assertSessionHasNoErrors();

        $indikator = Indikator::query()->where('kode', 'UJI-KUM')->firstOrFail();

        $this->assertSame(19800.0, $indikator->sasaran_riil);
        $this->assertSame(20195.0, $indikator->sasaran_dkk);
    }

    public function test_label_wajib_dipilih_minimal_satu(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('indikator.create'))
            ->post(route('indikator.store'), $this->isiForm(['label' => []]))
            ->assertSessionHasErrors(['label' => 'Pilih minimal satu label (SPM, PKP, MUTU, atau INM).']);

        $this->assertFalse(Indikator::query()->where('kode', 'UJI-01')->exists());
    }

    public function test_target_yang_bukan_angka_ditolak(): void
    {
        $this->seedDataUji();

        $this->actingAs($this->buatAdmin())
            ->from(route('indikator.create'))
            ->post(route('indikator.store'), $this->isiForm(['target' => 'delapan puluh']))
            ->assertSessionHasErrors('target');
    }

    public function test_pj_dapat_dipilih_lebih_dari_satu(): void
    {
        $this->seedDataUji();

        $asri = Pegawai::query()->where('nama', 'Ni Ketut Asri Hartini')->firstOrFail();
        $nadia = Pegawai::query()->where('nama', 'Nadia Rosselini')->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.store'), $this->isiForm(['pj' => [$asri->id, $nadia->id]]))
            ->assertSessionHasNoErrors();

        $indikator = Indikator::query()->where('kode', 'UJI-01')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['Ni Ketut Asri Hartini', 'Nadia Rosselini'],
            $indikator->pj->pluck('nama')->all()
        );
    }

    public function test_label_dan_pj_dapat_diganti_saat_menyunting(): void
    {
        $this->seedDataUji();
        $admin = $this->buatAdmin();

        $asri = Pegawai::query()->where('nama', 'Ni Ketut Asri Hartini')->firstOrFail();

        $this->actingAs($admin)->post(route('indikator.store'), $this->isiForm(['pj' => [$asri->id]]));

        $indikator = Indikator::query()->where('kode', 'UJI-01')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('indikator.update', $indikator), $this->isiForm([
                'label' => ['SPM', 'PKP'],
                'pj' => [],
            ]))
            ->assertSessionHasNoErrors();

        $indikator->refresh();

        $this->assertEqualsCanonicalizing(['SPM', 'PKP'], $indikator->daftarLabel());
        $this->assertCount(0, $indikator->pj);
    }

    public function test_sasaran_dapat_disimpan_sekaligus_dari_halaman_sasaran(): void
    {
        $this->seedDataUji();

        $spm01 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();
        $spm06 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-06'])->firstOrFail();

        $this->actingAs($this->buatAdmin())
            ->from(route('sasaran.index'))
            ->post(route('sasaran.simpan'), [
                'sasaran' => [
                    $spm01->id => ['riil' => '1.500', 'dkk' => '1.550'],
                    $spm06->id => ['riil' => '20.000', 'dkk' => ''],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1500.0, $spm01->fresh()->sasaran_riil);
        $this->assertSame(1550.0, $spm01->fresh()->sasaran_dkk);
        $this->assertSame(20000.0, $spm06->fresh()->sasaran_riil);
        $this->assertNull($spm06->fresh()->sasaran_dkk);
    }

    public function test_sasaran_yang_salah_tulis_tidak_menghapus_isi_lama(): void
    {
        $this->seedDataUji();

        $spm01 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();
        $sebelum = $spm01->sasaran_riil;

        $this->assertNotNull($sebelum);

        $this->actingAs($this->buatAdmin())
            ->from(route('sasaran.index'))
            ->post(route('sasaran.simpan'), [
                'sasaran' => [$spm01->id => ['riil' => 'seribu dua ratus', 'dkk' => '1.300']],
            ])
            ->assertSessionHasNoErrors();

        $spm01->refresh();

        // Sasaran riil tetap seperti semula, sasaran DKK ikut tersimpan.
        $this->assertSame($sebelum, $spm01->sasaran_riil);
        $this->assertSame(1300.0, $spm01->sasaran_dkk);
        $this->assertStringContainsString('SPM-01 (riil)', (string) session('peringatan'));
    }

    public function test_petugas_tidak_dapat_mengubah_sasaran(): void
    {
        $this->seedDataUji();

        $spm01 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();

        $this->actingAs($this->buatPetugas())
            ->post(route('sasaran.simpan'), [
                'sasaran' => [$spm01->id => ['riil' => '1', 'dkk' => '1']],
            ])
            ->assertForbidden();
    }

    public function test_pj_klaster_boleh_mengubah_sasaran(): void
    {
        $this->seedDataUji();

        $spm01 = Indikator::query()->where(['tahun' => 2026, 'kode' => 'SPM-01'])->firstOrFail();

        $this->actingAs($this->buatAkun(['pj_klaster']))
            ->from(route('sasaran.index'))
            ->post(route('sasaran.simpan'), [
                'sasaran' => [$spm01->id => ['riil' => '2.000', 'dkk' => '2.100']],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2000.0, $spm01->fresh()->sasaran_riil);
    }
}
