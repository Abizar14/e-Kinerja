<?php

namespace App\Support;

use App\Models\Indikator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lengkapi definisi operasional, keterangan pembilang, dan keterangan
 * penyebut indikator mutu dari lembar "Mutu" Excel PKP (hasil BacaMutuPkp).
 *
 * Nama indikator mutu di aplikasi sering tidak persis sama dengan nama
 * kegiatan di lembar Mutu, jadi dicocokkan dengan kemiripan kata. Hanya
 * pasangan yang cukup yakin yang dipakai; yang ragu hanya dilaporkan.
 * Kolom yang sudah terisi (lewat aplikasi atau templat) tidak ditimpa.
 */
class CocokDefinisiMutu
{
    /** Kata umum yang tidak membantu membedakan kegiatan. */
    private const KATA_UMUM = [
        'dan', 'yang', 'di', 'ke', 'pada', 'dengan', 'untuk', 'dari', 'setiap', 'semua', 'seluruh',
        'minimal', 'kali', 'sekali', 'oleh', 'dalam', 'atau', 'secara', 'serta', 'adalah', 'bagi',
        'puskesmas', 'petugas', 'melakukan', 'dilakukan', 'tiap', 'bulan',
    ];

    public function __construct(private int $tahun) {}

    /**
     * Cari pasangan tanpa menyimpan.
     *
     * @return array{cocok: array<int, array>, ragu: array<int, array>}
     *                                                                  cocok/ragu: ['indikator' => Indikator, 'kegiatan' => array, 'skor' => float]
     */
    public function cari(array $kegiatan): array
    {
        $hasil = ['cocok' => [], 'ragu' => []];
        if ($kegiatan === []) {
            return $hasil;
        }

        foreach ($this->indikatorMutu() as $indikator) {
            $kataInd = $this->kata($indikator->nama);
            if ($kataInd === []) {
                continue;
            }
            $kataKelompok = $this->kata(($indikator->kelompok?->nama ?? '').' '.($indikator->kelompok?->kode ?? ''));

            $terbaik = null;
            foreach ($kegiatan as $k) {
                $kataNama = $this->kata($k['nama']);
                $kataJudul = $this->kata((string) $k['judul']);
                $mirip = max($this->jaccard($kataInd, $kataNama), $this->jaccard($kataInd, $kataJudul));
                $tercakup = count(array_intersect($kataInd, array_unique([...$kataNama, ...$kataJudul]))) / count($kataInd);
                $sekelompok = count(array_intersect($kataKelompok, $this->kata($k['kelompok'])));

                $yakin = $mirip >= 0.6 || ($tercakup >= 0.85 && $mirip >= 0.3);
                $calon = [$yakin ? 1 : 0, round($mirip, 3), $sekelompok, round($tercakup, 3), -$k['baris']];

                if ($terbaik === null || $calon > $terbaik['urut']) {
                    $terbaik = ['urut' => $calon, 'kegiatan' => $k, 'yakin' => $yakin, 'skor' => $mirip, 'tercakup' => $tercakup];
                }
            }

            if ($terbaik['yakin']) {
                $hasil['cocok'][] = ['indikator' => $indikator, 'kegiatan' => $terbaik['kegiatan'], 'skor' => $terbaik['skor']];
            } elseif ($terbaik['tercakup'] >= 0.4 && $terbaik['skor'] >= 0.15) {
                $hasil['ragu'][] = ['indikator' => $indikator, 'kegiatan' => $terbaik['kegiatan'], 'skor' => $terbaik['skor']];
            }
        }

        return $hasil;
    }

    /**
     * Isi kolom yang masih kosong pada pasangan yang yakin.
     *
     * @return array{diisi: string[], sudah_lengkap: int, ragu: string[]}
     */
    public function simpan(array $kegiatan): array
    {
        $pasangan = $this->cari($kegiatan);
        $laporan = ['diisi' => [], 'sudah_lengkap' => 0, 'ragu' => []];

        DB::transaction(function () use ($pasangan, &$laporan) {
            foreach ($pasangan['cocok'] as ['indikator' => $indikator, 'kegiatan' => $k]) {
                $indikator->definisi = $indikator->definisi ?: $k['definisi'];
                $indikator->pembilang_ket = $indikator->pembilang_ket ?: ($k['pembilang'] ? Str::limit($k['pembilang'], 250, '…') : null);
                $indikator->penyebut_ket = $indikator->penyebut_ket ?: ($k['penyebut'] ? Str::limit($k['penyebut'], 250, '…') : null);

                if ($indikator->isDirty()) {
                    $indikator->save();
                    $laporan['diisi'][] = "{$indikator->kode} \"".Str::limit($indikator->nama, 50)."\" ← Mutu baris {$k['baris']} \"".Str::limit($k['nama'], 50).'"';
                } else {
                    $laporan['sudah_lengkap']++;
                }
            }
        });

        foreach ($pasangan['ragu'] as ['indikator' => $indikator, 'kegiatan' => $k]) {
            if (! $indikator->definisi) {
                $laporan['ragu'][] = "{$indikator->kode} \"".Str::limit($indikator->nama, 50)."\" mungkin = Mutu baris {$k['baris']} \"".Str::limit($k['nama'], 50).'"';
            }
        }

        return $laporan;
    }

    /** Indikator berlabel MUTU atau INM tahun ini. */
    private function indikatorMutu(): Collection
    {
        $id = DB::table('indikator_label')->whereIn('label', ['MUTU', 'INM'])->pluck('indikator_id');

        return Indikator::query()->tahun($this->tahun)->whereIn('id', $id)->with('kelompok')->orderBy('kode')->get();
    }

    /** Kata penting (huruf kecil, tanpa kata umum), unik. */
    private function kata(string $teks): array
    {
        $teks = mb_strtolower(Str::ascii($teks));
        // Salah ketik yang sering muncul di Excel.
        $teks = str_replace(['indentifikasi', 'resiko', 'assesment', 'asessment'], ['identifikasi', 'risiko', 'asesmen', 'asesmen'], $teks);
        preg_match_all('/[a-z]{3,}/', $teks, $m);

        return array_values(array_unique(array_diff($m[0], self::KATA_UMUM)));
    }

    private function jaccard(array $a, array $b): float
    {
        $gabung = count(array_unique([...$a, ...$b]));

        return $gabung === 0 ? 0.0 : count(array_intersect($a, $b)) / $gabung;
    }
}
