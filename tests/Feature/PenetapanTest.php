<?php

namespace Tests\Feature;

use App\Models\Indikator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes alur penetapan indikator: Draf -> Diusulkan -> Ditetapkan. */
class PenetapanTest extends TestCase
{
    use RefreshDatabase;

    private function buatDraf(array $atribut = []): Indikator
    {
        return Indikator::create(array_merge([
            'tahun' => 2026,
            'kode' => 'UJI-01',
            'nama' => 'Indikator uji',
            'tipe_input' => 'rasio_bulanan',
            'satuan' => '%',
            'target' => 80,
            'operator' => '>=',
            'status' => 'draf',
            'aktif' => true,
        ], $atribut));
    }

    /** Isian form indikator yang sah, siap diubah sebagian. */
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

    public function test_admin_tidak_dapat_menetapkan_indikator(): void
    {
        $this->seedDataUji();

        $indikator = $this->buatDraf(['status' => 'diusulkan']);

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.tetapkan', $indikator))
            ->assertForbidden();

        $this->assertSame('diusulkan', $indikator->fresh()->status);
    }

    public function test_tim_mutu_tidak_dapat_menetapkan_indikator(): void
    {
        $this->seedDataUji();

        $indikator = $this->buatDraf(['status' => 'diusulkan']);

        $this->actingAs($this->buatAkun(['tim_mutu']))
            ->post(route('indikator.tetapkan', $indikator))
            ->assertForbidden();

        $this->actingAs($this->buatAkun(['tim_mutu']))
            ->post(route('indikator.tetapkan-semua'), ['tahun' => 2026])
            ->assertForbidden();
    }

    public function test_alur_lengkap_usulkan_tetapkan_ubah_tetapkan_ulang(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $kapus = $this->buatKapus();
        $indikator = $this->buatDraf();

        // 1. Admin mengusulkan.
        $this->actingAs($admin)
            ->from(route('indikator.edit', $indikator))
            ->post(route('indikator.usulkan', $indikator))
            ->assertSessionHasNoErrors();

        $this->assertSame('diusulkan', $indikator->fresh()->status);

        // 2. Kepala Puskesmas menetapkan.
        $this->actingAs($kapus)
            ->from(route('indikator.edit', $indikator))
            ->post(route('indikator.tetapkan', $indikator))
            ->assertSessionHasNoErrors();

        $indikator->refresh();
        $this->assertSame('ditetapkan', $indikator->status);
        $this->assertSame($kapus->id, $indikator->ditetapkan_oleh);
        $this->assertNotNull($indikator->ditetapkan_pada);

        // 3. Admin mengubah target, status kembali menjadi diusulkan.
        $this->actingAs($admin)
            ->put(route('indikator.update', $indikator), $this->isiForm(['target' => '90']))
            ->assertSessionHasNoErrors();

        $indikator->refresh();
        $this->assertSame('diusulkan', $indikator->status);
        $this->assertSame(90.0, $indikator->target);
        $this->assertNull($indikator->ditetapkan_oleh);
        $this->assertStringContainsString('target', (string) $indikator->catatan_status);

        // 4. Kepala Puskesmas menetapkan massal.
        $this->actingAs($kapus)
            ->from(route('indikator.index'))
            ->post(route('indikator.tetapkan-semua'), ['tahun' => 2026])
            ->assertSessionHasNoErrors();

        $this->assertSame('ditetapkan', $indikator->fresh()->status);
        $this->assertSame(0, Indikator::query()->tahun(2026)->where('status', 'diusulkan')->count());
    }

    public function test_perubahan_kolom_biasa_tidak_mengubah_status(): void
    {
        $this->seedDataUji();

        $admin = $this->buatAdmin();
        $kapus = $this->buatKapus();
        $indikator = $this->buatDraf(['status' => 'ditetapkan', 'ditetapkan_oleh' => $kapus->id]);

        // Definisi bukan kolom penting, jadi status tetap ditetapkan.
        $this->actingAs($admin)
            ->put(route('indikator.update', $indikator), $this->isiForm(['definisi' => 'Penjelasan tambahan.']))
            ->assertSessionHasNoErrors();

        $this->assertSame('ditetapkan', $indikator->fresh()->status);
    }

    public function test_kapus_mengubah_sendiri_tidak_membuat_status_turun(): void
    {
        $this->seedDataUji();

        $kapus = $this->buatKapus();
        $indikator = $this->buatDraf(['status' => 'ditetapkan', 'ditetapkan_oleh' => $kapus->id]);

        $this->actingAs($kapus)
            ->put(route('indikator.update', $indikator), $this->isiForm(['target' => '95']))
            ->assertSessionHasNoErrors();

        $indikator->refresh();
        $this->assertSame('ditetapkan', $indikator->status);
        $this->assertSame(95.0, $indikator->target);
    }

    public function test_indikator_tanpa_target_tidak_dapat_ditetapkan(): void
    {
        $this->seedDataUji();

        $indikator = $this->buatDraf(['status' => 'diusulkan', 'target' => null]);

        $this->actingAs($this->buatKapus())
            ->post(route('indikator.tetapkan', $indikator))
            ->assertForbidden();

        $this->assertSame('diusulkan', $indikator->fresh()->status);
    }

    public function test_indikator_tipe_skor_boleh_ditetapkan_tanpa_target(): void
    {
        $this->seedDataUji();

        $indikator = $this->buatDraf([
            'kode' => 'PKP-K1-01',
            'status' => 'diusulkan',
            'tipe_input' => 'skor',
            'target' => null,
        ]);

        $this->actingAs($this->buatKapus())
            ->from(route('indikator.edit', $indikator))
            ->post(route('indikator.tetapkan', $indikator))
            ->assertSessionHasNoErrors();

        $this->assertSame('ditetapkan', $indikator->fresh()->status);
    }

    public function test_tetapkan_massal_melewati_indikator_tanpa_target(): void
    {
        $this->seedDataUji();

        $lengkap = $this->buatDraf(['kode' => 'UJI-LENGKAP', 'status' => 'diusulkan']);
        $kosong = $this->buatDraf(['kode' => 'UJI-KOSONG', 'status' => 'diusulkan', 'target' => null]);

        $this->actingAs($this->buatKapus())
            ->from(route('indikator.index'))
            ->post(route('indikator.tetapkan-semua'), ['tahun' => 2026]);

        $this->assertSame('ditetapkan', $lengkap->fresh()->status);
        $this->assertSame('diusulkan', $kosong->fresh()->status);
        $this->assertStringContainsString('UJI-KOSONG', (string) session('peringatan'));
    }

    public function test_usulkan_semua_draf_oleh_admin(): void
    {
        $this->seedDataUji();

        $this->buatDraf(['kode' => 'UJI-A']);
        $this->buatDraf(['kode' => 'UJI-B']);

        $this->actingAs($this->buatAdmin())
            ->from(route('indikator.index'))
            ->post(route('indikator.usulkan-semua'), ['tahun' => 2026])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Indikator::query()->tahun(2026)->where('status', 'draf')->count());
        $this->assertSame(2, Indikator::query()->tahun(2026)->where('status', 'diusulkan')->count());
    }

    public function test_kembalikan_ke_draf_wajib_memberi_catatan(): void
    {
        $this->seedDataUji();

        $kapus = $this->buatKapus();
        $indikator = $this->buatDraf(['status' => 'ditetapkan', 'ditetapkan_oleh' => $kapus->id]);

        // Tanpa catatan ditolak.
        $this->actingAs($kapus)
            ->from(route('indikator.edit', $indikator))
            ->post(route('indikator.kembalikan', $indikator), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->assertSame('ditetapkan', $indikator->fresh()->status);

        // Dengan catatan berhasil.
        $this->actingAs($kapus)
            ->from(route('indikator.edit', $indikator))
            ->post(route('indikator.kembalikan', $indikator), [
                'catatan' => 'Target belum sesuai pedoman terbaru.',
            ])
            ->assertSessionHasNoErrors();

        $indikator->refresh();
        $this->assertSame('draf', $indikator->status);
        $this->assertNull($indikator->ditetapkan_oleh);
        $this->assertStringContainsString('Target belum sesuai pedoman terbaru.', (string) $indikator->catatan_status);
    }

    public function test_petugas_tidak_dapat_mengusulkan_maupun_mengembalikan(): void
    {
        $this->seedDataUji();

        $indikator = $this->buatDraf();
        $petugas = $this->buatPetugas();

        $this->actingAs($petugas)->post(route('indikator.usulkan', $indikator))->assertForbidden();
        $this->actingAs($petugas)
            ->post(route('indikator.kembalikan', $indikator), ['catatan' => 'coba'])
            ->assertForbidden();
        $this->actingAs($petugas)->post(route('indikator.usulkan-semua'), ['tahun' => 2026])->assertForbidden();
    }

    public function test_indikator_yang_sudah_ditetapkan_tidak_dapat_diusulkan_lagi(): void
    {
        $this->seedDataUji();

        $kapus = $this->buatKapus();
        $indikator = $this->buatDraf(['status' => 'ditetapkan', 'ditetapkan_oleh' => $kapus->id]);

        $this->actingAs($this->buatAdmin())
            ->post(route('indikator.usulkan', $indikator))
            ->assertForbidden();
    }
}
