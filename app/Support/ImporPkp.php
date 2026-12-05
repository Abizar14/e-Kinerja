<?php

namespace App\Support;

use App\Models\Capaian;
use App\Models\Indikator;
use App\Models\Kelompok;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyimpan hasil BacaPkp ke basis data.
 *
 * - Indikator PKP yang angkanya sama dengan indikator SPM (mis. ANC,
 *   hipertensi, TB) tidak dibuat dua kali: indikator SPM-nya diberi data
 *   PKP (letak, sasaran, dan target PKP), dan angka bulanannya tetap dari SPM.
 * - Indikator PKP lainnya dibuat atau diperbarui, dicocokkan dengan nama
 *   dan klasternya, sehingga impor boleh diulang.
 * - Angka bulan yang sudah diisi atau diverifikasi lewat aplikasi tidak
 *   pernah ditimpa.
 */
class ImporPkp
{
    private array $laporan = [
        'baru' => 0, 'diperbarui' => 0, 'ditautkan_spm' => 0,
        'bulan_disimpan' => 0, 'bulan_dilewati' => 0,
        'tautan' => [], 'perlu_dicek' => [],
    ];

    /** Angka bulanan indikator SPM: kode => [bulan => jumlah]. */
    private array $angkaSpm = [];

    public function __construct(private int $tahun) {}

    /**
     * @param  array  $daun  hasil BacaPkp::baca()['indikator']
     */
    public function simpan(array $daun): array
    {
        $petaKelompok = Kelompok::query()->pluck('id', 'kode')->all();
        $spm = $this->indikatorSpm();
        $pasangan = $this->cariPasanganSpm($daun, $spm);

        DB::transaction(function () use ($daun, $petaKelompok, $spm, $pasangan) {
            $urutanPerKelompok = [];

            foreach ($daun as $i => $baris) {
                $urutanPerKelompok[$baris['kelompok']] = ($urutanPerKelompok[$baris['kelompok']] ?? 0) + 1;
                $urutan = $urutanPerKelompok[$baris['kelompok']];

                if (isset($pasangan[$i])) {
                    $this->tautkanSpm($spm[$pasangan[$i]], $baris);

                    continue;
                }

                $indikator = $this->simpanIndikator($baris, $petaKelompok[$baris['kelompok']] ?? null, $urutan);
                $this->simpanBulanan($indikator, $baris);

                foreach ($baris['catatan'] as $catatan) {
                    $this->laporan['perlu_dicek'][] = "{$indikator->kode} ({$baris['lembar']} baris {$baris['baris']}): {$catatan}";
                }
            }
        });

        return $this->laporan;
    }

    // ------------------------------------------------------------------
    // Pasangan dengan indikator SPM
    // ------------------------------------------------------------------

    /** Indikator SPM tahun ini beserta angka bulanannya. */
    private function indikatorSpm(): Collection
    {
        $daftar = Indikator::query()->tahun($this->tahun)->label('SPM')->get()->keyBy('kode');
        $capaian = Capaian::query()->whereIn('indikator_id', $daftar->pluck('id'))->get()->groupBy('indikator_id');

        foreach ($daftar as $kode => $satu) {
            $this->angkaSpm[$kode] = ($capaian->get($satu->id) ?? collect())
                ->mapWithKeys(fn (Capaian $c) => [$c->bulan => $c->pembilang === null ? null : (float) $c->pembilang])
                ->all();
        }

        return $daftar;
    }

    /**
     * Cari baris PKP yang sama dengan indikator SPM.
     * Tanda "SPM 8" pada judul langsung dipakai; selain itu angka bulanan
     * harus sama pada sedikitnya 4 bulan dan separuh bulan yang terisi.
     *
     * @return array<int, string> indeks daun => kode SPM
     */
    private function cariPasanganSpm(array $daun, Collection $spm): array
    {
        $calon = [];

        foreach ($daun as $i => $baris) {
            if ($baris['persen']) {
                continue;
            }

            $teks = implode(' ', [...$baris['jalur'], $baris['nama']]);
            if (preg_match('/SPM\s*-?\s*(\d{1,2})\b/i', $teks, $m)) {
                $kode = 'SPM-'.str_pad($m[1], 2, '0', STR_PAD_LEFT);
                if ($spm->has($kode)) {
                    $calon[] = [$i, $kode, 1000];

                    continue;
                }
            }

            $terisi = array_filter($baris['bulanan'], fn ($v) => $v !== null && $v > 0);
            if (count($terisi) < 4) {
                continue;
            }

            foreach ($spm->keys() as $kode) {
                $sama = 0;
                foreach ($terisi as $bulan => $nilai) {
                    $lain = $this->angkaSpm[$kode][$bulan] ?? null;
                    if ($lain !== null && abs($lain - $nilai) < 0.5) {
                        $sama++;
                    }
                }

                if ($sama >= 4 && $sama >= 0.5 * count($terisi)) {
                    $calon[] = [$i, $kode, $sama];
                }
            }
        }

        // Skor tertinggi dulu; satu SPM hanya untuk satu baris PKP.
        usort($calon, fn ($a, $b) => [$b[2], $a[0]] <=> [$a[2], $b[0]]);

        $pasangan = [];
        $terpakai = [];
        foreach ($calon as [$i, $kode]) {
            if (isset($pasangan[$i]) || isset($terpakai[$kode])) {
                continue;
            }
            $pasangan[$i] = $kode;
            $terpakai[$kode] = true;
        }

        return $pasangan;
    }

    private function tautkanSpm(Indikator $indikator, array $baris): void
    {
        // Sasaran PKP yang janggal (lebih kecil dari capaian sebulan)
        // tidak dipakai; sasaran SPM yang berlaku.
        $sasaranJanggal = collect($baris['catatan'])->contains(fn ($c) => str_starts_with($c, 'Sasaran ('));

        $indikator->fill([
            'pkp_jalur' => [$baris['kelompok'], ...$baris['jalur']],
            'pkp_urutan' => $this->urutanExcel($baris),
            'pkp_hitung' => $baris['hitung'],
            'pkp_sasaran' => $sasaranJanggal ? null : $baris['sasaran'],
            'pkp_target' => $baris['target'],
            'pkp_target_abs' => $sasaranJanggal ? null : $baris['target_abs'],
            // Definisi dan cara hitung dari Excel PKP hanya mengisi yang kosong.
            'definisi' => $indikator->definisi ?: $baris['definisi'],
            'pembilang_ket' => $indikator->pembilang_ket ?: ($baris['pembilang'] ? Str::limit($baris['pembilang'], 250, '…') : null),
            'penyebut_ket' => $indikator->penyebut_ket ?: ($baris['penyebut'] ? Str::limit($baris['penyebut'], 250, '…') : null),
        ])->save();

        $label = $indikator->daftarLabel();
        if (! in_array('PKP', $label, true)) {
            $indikator->aturLabel([...$label, 'PKP']);
        }

        $this->laporan['ditautkan_spm']++;
        $this->laporan['tautan'][] = "{$baris['lembar']} baris {$baris['baris']} \"".Str::limit($baris['nama'], 60)."\" memakai angka {$indikator->kode}";

        if ($sasaranJanggal) {
            $this->laporan['perlu_dicek'][] = "{$indikator->kode} ({$baris['lembar']} baris {$baris['baris']}): sasaran PKP janggal, dipakai sasaran SPM.";
        }
    }

    // ------------------------------------------------------------------
    // Indikator PKP biasa
    // ------------------------------------------------------------------

    private function simpanIndikator(array $baris, ?int $kelompokId, int $urutan): Indikator
    {
        $nama = Str::limit($baris['nama'], 250, '…');
        $jalur = [$baris['kelompok'], ...$baris['jalur']];

        $indikator = Indikator::query()
            ->tahun($this->tahun)
            ->label('PKP')
            ->whereNotNull('pkp_jalur')
            ->where('kelompok_id', $kelompokId)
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
            'jenis_pelayanan' => Str::limit((string) (end($jalur) ?: ''), 250, '…') ?: null,
            'tipe_input' => $baris['persen'] ? 'rasio_bulanan' : 'kumulatif_sasaran',
            'satuan' => $baris['persen'] ? '%' : Str::limit((string) $baris['satuan'], 30, ''),
            'pembilang_ket' => $baris['pembilang'] ? Str::limit($baris['pembilang'], 250, '…') : null,
            'penyebut_ket' => $baris['penyebut'] ? Str::limit($baris['penyebut'], 250, '…') : null,
            'target' => $baris['target'],
            'operator' => $baris['operator'],
            'sifat' => 'bulanan',
            'sasaran_riil' => $baris['persen'] ? null : $baris['sasaran'],
            'pkp_jalur' => $jalur,
            'pkp_hitung' => $baris['hitung'],
            'pkp_sasaran' => null,
            'pkp_target' => null,
            'pkp_target_abs' => $baris['target_abs'],
            'pkp_urutan' => $this->urutanExcel($baris),
            'aktif' => true,
        ];

        if ($indikator === null) {
            $indikator = Indikator::create($kolom + [
                'tahun' => $this->tahun,
                'kode' => $this->kodeBaru($baris['kelompok']),
                'status' => 'ditetapkan',
                'catatan_status' => 'Diimpor dari Excel PKP '.$this->tahun.' ('.$baris['lembar'].' baris '.$baris['baris'].').',
                'urutan' => 1000 + $urutan,
            ]);
            $indikator->aturLabel(['PKP']);
            $this->laporan['baru']++;
        } else {
            $indikator->fill($kolom)->save();
            $this->laporan['diperbarui']++;
        }

        return $indikator;
    }

    /** Urutan tampil: lembar dulu, lalu nomor baris di Excel. */
    private function urutanExcel(array $baris): int
    {
        $lembar = array_search($baris['kelompok'], array_values(BacaPkp::LEMBAR), true);

        return (($lembar === false ? 9 : $lembar) + 1) * 1000 + (int) $baris['baris'];
    }

    private function kodeBaru(string $kelompok): string
    {
        $awalan = "PKP-{$kelompok}-";
        $ada = Indikator::query()->tahun($this->tahun)->where('kode', 'like', $awalan.'%')->pluck('kode')->all();

        $nomor = 1;
        while (in_array($awalan.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT), $ada, true)) {
            $nomor++;
        }

        return $awalan.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Angka bulanan: jumlah layanan (pembilang) atau persen (nilai saja).
     * Analisa, hambatan, dan RTL dari Excel ditempel pada bulan terakhir
     * yang terisi.
     */
    private function simpanBulanan(Indikator $indikator, array $baris): void
    {
        $terakhir = null;

        foreach ($baris['bulanan'] as $bulan => $angka) {
            $capaian = Capaian::firstOrNew(['indikator_id' => $indikator->id, 'bulan' => $bulan]);

            if ($capaian->exists && ($capaian->diisi_oleh !== null || $capaian->terkunci || $capaian->status === 'terverifikasi')) {
                $this->laporan['bulan_dilewati']++;

                continue;
            }

            if ($angka === null) {
                if ($capaian->exists) {
                    $capaian->delete();
                }

                continue;
            }

            if ($baris['persen']) {
                $capaian->pembilang = null;
                $capaian->penyebut = null;
                $capaian->nilai = $angka;
            } else {
                $capaian->pembilang = $angka;
                $capaian->penyebut = null;
                $capaian->hitungNilai($indikator);
            }

            $capaian->status = 'terkirim';
            $capaian->save();

            $terakhir = $capaian;
            $this->laporan['bulan_disimpan']++;
        }

        $analisa = trim(implode("\n", array_filter([
            $baris['analisa'],
            $baris['hambatan'] ? 'Hambatan: '.$baris['hambatan'] : null,
        ])));

        if ($terakhir !== null && ($analisa !== '' || $baris['rtl'])) {
            $terakhir->analisa = $analisa !== '' ? $analisa : $terakhir->analisa;
            $terakhir->rtl = $baris['rtl'] ?? $terakhir->rtl;
            $terakhir->save();
        }
    }
}
