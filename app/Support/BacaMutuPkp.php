<?php

namespace App\Support;

/**
 * Baca lembar "Mutu" (Mutu Pelayanan Puskesmas) dari Excel PKP, hanya untuk
 * definisi operasional dan cara perhitungannya.
 *
 * Bentuk lembar:
 * - Baris judul: "Jenis Kegiatan", "Definisi Operasional", "Pembilang",
 *   "Penyebut", "Satuan" (pembilang/penyebut boleh di baris bawahnya,
 *   di bawah judul gabungan "Cara Perhitungan").
 * - Baris kelompok: angka romawi atau huruf di kolom No (mis. "I",
 *   "SASARAN KESELAMATAN PASIEN"; "a", "Kewaspadaan standar").
 * - Baris subjudul: hanya nama kegiatan, tanpa definisi
 *   (mis. "1. Identifikasi Pasien dengan benar").
 * - Baris kegiatan: nama, definisi, pembilang, penyebut. Nama yang kosong
 *   memakai subjudul di atasnya.
 * - Berhenti di baris "Total nilai ..." atau "Rata-rata kinerja".
 *
 * Angka bulanan tidak dibaca: angka mutu tetap dari impor indikator mutu.
 */
class BacaMutuPkp
{
    public function __construct(private BacaXlsx $xlsx) {}

    public function lembar(): ?string
    {
        foreach ($this->xlsx->namaSheet() as $nama) {
            if (preg_match('/^mutu(\s+pelayanan)?$/i', trim($nama))) {
                return $nama;
            }
        }

        return null;
    }

    /**
     * @return array{kegiatan: array<int, array>, dilewati: string[]}|null null bila lembar tidak ada
     */
    public function baca(): ?array
    {
        $lembar = $this->lembar();
        if ($lembar === null) {
            return null;
        }

        $isi = $this->xlsx->isiSheet($lembar);
        $kolom = $this->cariKolom($isi);
        if ($kolom === null) {
            return ['kegiatan' => [], 'dilewati' => ["Lembar {$lembar}: kolom \"Definisi Operasional\", \"Pembilang\", dan \"Penyebut\" tidak ditemukan."]];
        }

        $kegiatan = [];
        $kelompok = null;
        $sub = null;
        $judul = null;
        $terakhir = $isi === [] ? 0 : max(array_keys($isi));

        for ($r = $kolom['mulai']; $r <= $terakhir; $r++) {
            $sel = $isi[$r] ?? [];
            $nama = $this->teks($sel[$kolom['nama']] ?? null);
            $no = $this->teks($sel[$kolom['no']] ?? null);
            $definisi = $this->teks($sel[$kolom['definisi']] ?? null);

            if ($nama !== null && preg_match('/^total\s+nilai|^rata-?\s*rata\s+kinerja/i', $nama)) {
                break;
            }

            if ($definisi === null) {
                if ($nama === null) {
                    continue;
                }

                if ($no !== null && preg_match('/^[IVX]+\.?$/', $no)) {
                    $kelompok = $nama;
                    $sub = $judul = null;
                } elseif ($no !== null && preg_match('/^[a-z]\.?$/i', $no)) {
                    $sub = $nama;
                    $judul = $this->buangNomor($nama);
                } else {
                    $judul = $this->buangNomor($nama);
                }

                continue;
            }

            $namaKegiatan = $nama !== null ? $this->buangNomor($nama) : $judul;
            if ($namaKegiatan === null) {
                continue;
            }

            $kegiatan[] = [
                'baris' => $r,
                'nama' => $namaKegiatan,
                'judul' => $judul,
                'kelompok' => trim(implode(' / ', array_filter([$kelompok, $sub]))),
                'definisi' => $definisi,
                'pembilang' => $this->teks($sel[$kolom['pembilang']] ?? null),
                'penyebut' => $kolom['penyebut'] === null ? null : $this->teks($sel[$kolom['penyebut']] ?? null),
            ];
        }

        return ['kegiatan' => $kegiatan, 'dilewati' => []];
    }

    /** Letak kolom dari baris judul (dicari di 10 baris pertama). */
    private function cariKolom(array $isi): ?array
    {
        foreach ($isi as $r => $sel) {
            if ($r > 10) {
                break;
            }

            $kolom = ['nama' => null, 'definisi' => null, 'pembilang' => null, 'penyebut' => null, 'no' => null];
            // Pembilang/penyebut bisa di baris judul atau baris di bawahnya.
            foreach ([$sel, $isi[$r + 1] ?? []] as $i => $baris) {
                foreach ($baris as $k => $v) {
                    $t = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v) ?? ''));
                    if ($t === '') {
                        continue;
                    }
                    if ($i === 0 && $t === 'no') {
                        $kolom['no'] = $k;
                    } elseif ($i === 0 && str_contains($t, 'jenis kegiatan')) {
                        $kolom['nama'] ??= $k;
                    } elseif ($i === 0 && str_contains($t, 'definisi')) {
                        $kolom['definisi'] ??= $k;
                    } elseif ($t === 'pembilang') {
                        $kolom['pembilang'] ??= $k;
                    } elseif ($t === 'penyebut') {
                        $kolom['penyebut'] ??= $k;
                    }
                }
            }

            if ($kolom['nama'] !== null && $kolom['definisi'] !== null && $kolom['pembilang'] !== null) {
                $kolom['no'] ??= 1;
                $kolom['mulai'] = $r + 1;

                return $kolom;
            }
        }

        return null;
    }

    private function teks(mixed $v): ?string
    {
        if (! is_string($v)) {
            return null;
        }

        $t = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $v) ?? '');

        if ($t === '' || is_numeric(str_replace(',', '.', $t))) {
            return null;
        }

        return $t;
    }

    /** Buang nomor depan seperti "1.", "a.", "b)". */
    private function buangNomor(string $t): string
    {
        $bersih = trim(preg_replace('/^(\d{1,2}|[a-z])\s*[\.\)]\s*(?=\S)/i', '', $t) ?? $t);

        return $bersih === '' ? $t : $bersih;
    }
}
