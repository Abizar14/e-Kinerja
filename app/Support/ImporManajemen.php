<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Simpan variabel manajemen PKP Klaster 1 hasil BacaManajemen.
 *
 * Tiap variabel menjadi indikator bertipe skor (0/4/7/10) berlabel PKP di
 * kelompok K1, dengan kode PKP-K1-nn. Dicocokkan dengan nama, jadi aman
 * diulang. Skor bulan yang sudah diisi lewat aplikasi tidak ditimpa.
 */
class ImporManajemen
{
    private array $laporan = ['baru' => 0, 'diperbarui' => 0, 'bulan_disimpan' => 0, 'bulan_dilewati' => 0, 'perlu_dicek' => []];

    public function __construct(private int $tahun) {}

    public function simpan(array $variabel): array
    {
        $kelompokId = Kelompok::query()->where('kode', 'K1')->value('id')
            ?? throw new RuntimeException('Kelompok K1 (Klaster 1 - Manajemen) belum ada di data master.');

        DB::transaction(function () use ($variabel, $kelompokId) {
            foreach ($variabel as $i => $baris) {
                $indikator = $this->simpanIndikator($baris, $kelompokId, $i);
                $this->simpanBulanan($indikator, $baris);

                foreach ($baris['catatan'] as $catatan) {
                    $this->laporan['perlu_dicek'][] = "{$indikator->kode} (baris {$baris['baris']}): {$catatan}";
                }
            }
        });

        return $this->laporan;
    }

    private function simpanIndikator(array $baris, int $kelompokId, int $urutan): Indikator
    {
        $nama = Str::limit($baris['nama'], 250, '…');
        $jalur = array_values(array_filter(['K1', $baris['kelompok'], $baris['sub']]));

        $indikator = Indikator::query()
            ->tahun($this->tahun)
            ->label('PKP')
            ->where('kelompok_id', $kelompokId)
            ->where('tipe_input', 'skor')
            ->where('nama', $nama)
            ->first();

        $definisi = $baris['definisi'];
        if (mb_strlen($baris['nama']) > 250) {
            $definisi = trim($baris['nama']."\n".$definisi);
        }

        $kolom = [
            'nama' => $nama,
            'definisi' => $definisi,
            'kelompok_id' => $kelompokId,
            'jenis_pelayanan' => Str::limit($baris['kelompok'], 250, '…'),
            'tipe_input' => 'skor',
            'satuan' => 'skor',
            'target' => null,
            'operator' => '>=',
            'sifat' => 'bulanan',
            'pkp_jalur' => $jalur,
            'pkp_hitung' => 'terakhir',
            'pkp_urutan' => (int) $baris['baris'],
            'skor_skala' => $baris['skala'] === [] ? null : $baris['skala'],
            'aktif' => true,
        ];

        if ($indikator === null) {
            $indikator = Indikator::create($kolom + [
                'tahun' => $this->tahun,
                'kode' => $this->kodeBaru(),
                'status' => 'ditetapkan',
                'catatan_status' => 'Diimpor dari Excel PKP '.$this->tahun.' (Klaster 1 baris '.$baris['baris'].').',
                'urutan' => 900 + $urutan,
            ]);
            $indikator->aturLabel(['PKP']);
            $this->laporan['baru']++;
        } else {
            $indikator->fill($kolom)->save();
            $this->laporan['diperbarui']++;
        }

        return $indikator;
    }

    private function kodeBaru(): string
    {
        $awalan = 'PKP-K1-';
        $ada = Indikator::query()->tahun($this->tahun)->where('kode', 'like', $awalan.'%')->pluck('kode')->all();

        $nomor = 1;
        while (in_array($awalan.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT), $ada, true)) {
            $nomor++;
        }

        return $awalan.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
    }

    private function simpanBulanan(Indikator $indikator, array $baris): void
    {
        foreach ($baris['bulanan'] as $bulan => $skor) {
            $capaian = Capaian::firstOrNew(['indikator_id' => $indikator->id, 'bulan' => $bulan]);

            if ($capaian->exists && ($capaian->diisi_oleh !== null || $capaian->terkunci || $capaian->status === 'terverifikasi')) {
                $this->laporan['bulan_dilewati']++;

                continue;
            }

            if ($skor === null) {
                if ($capaian->exists) {
                    $capaian->delete();
                }

                continue;
            }

            $capaian->pembilang = null;
            $capaian->penyebut = null;
            $capaian->nilai = $skor;
            $capaian->status = 'terkirim';
            $capaian->save();
            $this->laporan['bulan_disimpan']++;
        }
    }
}
