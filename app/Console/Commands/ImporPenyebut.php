<?php

namespace App\Console\Commands;

use App\Models\Indikator;
use App\Models\Setting;
use App\Support\Angka;
use App\Support\BacaXlsx;
use App\Support\Catat;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

/**
 * Impor penyebut tetap indikator mutu dari templat Excel
 * "Templat_Penyebut_Indikator_Mutu" yang sudah diisi Tim Mutu.
 *
 * Kolom yang dibaca (dicari dari judulnya): Kode, Keterangan pembilang,
 * Penyebut tetap, Keterangan penyebut, dan bila ada: Ya/Tidak, Definisi.
 * Sel kosong tidak mengubah apa pun, jadi isian lewat aplikasi aman.
 * Definisi dan keterangan berlaku untuk semua tipe indikator; penyebut
 * tetap dan Ya/Tidak hanya untuk indikator rasio.
 */
class ImporPenyebut extends Command
{
    protected $signature = 'ekinerja:impor-penyebut
                            {berkas : Berkas templat penyebut (.xlsx) yang sudah diisi}
                            {--tahun= : Tahun indikator (bawaan: tahun aktif di Pengaturan)}';

    protected $description = 'Impor penyebut tetap indikator mutu dari templat Excel';

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');

        if (! is_file($berkas)) {
            $this->error("Berkas {$berkas} tidak ditemukan.");

            return self::FAILURE;
        }

        $tahun = (int) ($this->option('tahun') ?: Setting::tahunAktif());

        try {
            $xlsx = new BacaXlsx($berkas);
            $isi = $xlsx->isiSheet($xlsx->namaSheet()[0]);
        } catch (Throwable $e) {
            $this->error('Berkas tidak bisa dibaca: '.$e->getMessage());

            return self::FAILURE;
        }

        // Cari baris judul.
        $kolom = null;
        $barisJudul = null;
        foreach ($isi as $r => $sel) {
            $peta = [];
            foreach ($sel as $k => $v) {
                $t = mb_strtolower(trim((string) $v));
                if ($t === 'kode') {
                    $peta['kode'] = $k;
                } elseif (str_starts_with($t, 'penyebut tetap')) {
                    $peta['tetap'] = $k;
                } elseif (str_starts_with($t, 'keterangan penyebut')) {
                    $peta['ket_penyebut'] = $k;
                } elseif (str_starts_with($t, 'keterangan pembilang')) {
                    $peta['ket_pembilang'] = $k;
                } elseif (preg_match('/^(jawaban\s+)?ya\s*\/?\s*tidak/', $t)) {
                    $peta['ya_tidak'] = $k;
                } elseif (str_starts_with($t, 'definisi')) {
                    $peta['definisi'] = $k;
                }
            }
            if (isset($peta['kode'], $peta['tetap'])) {
                $kolom = $peta;
                $barisJudul = $r;
                break;
            }
        }

        if ($kolom === null) {
            $this->error('Kolom "Kode" dan "Penyebut tetap" tidak ditemukan. Pakai templat penyebut indikator mutu.');

            return self::FAILURE;
        }

        $hitung = ['diisi' => 0, 'kosong' => 0, 'tidak_dikenal' => 0, 'bukan_rasio' => 0];
        $diisi = [];

        foreach ($isi as $r => $sel) {
            if ($r <= $barisJudul) {
                continue;
            }

            $kode = trim((string) ($sel[$kolom['kode']] ?? ''));
            if ($kode === '') {
                continue;
            }

            $mentah = $sel[$kolom['tetap']] ?? null;
            $tetap = is_int($mentah) || is_float($mentah) ? (float) $mentah : Angka::parse($mentah);
            $ketPembilang = isset($kolom['ket_pembilang']) ? trim((string) ($sel[$kolom['ket_pembilang']] ?? '')) : '';
            $ketPenyebut = isset($kolom['ket_penyebut']) ? trim((string) ($sel[$kolom['ket_penyebut']] ?? '')) : '';
            // Kolom "Ya/Tidak": isi "ya" (atau ✓, 1) untuk indikator terlaksana/tidak.
            $yaTidak = isset($kolom['ya_tidak'])
                && in_array(mb_strtolower(trim((string) ($sel[$kolom['ya_tidak']] ?? ''))), ['ya', 'y', '1', '✓', 'v'], true);

            $definisi = isset($kolom['definisi']) ? trim((string) ($sel[$kolom['definisi']] ?? '')) : '';
            $adaPenyebut = ($tetap !== null && $tetap > 0) || $yaTidak;

            if (! $adaPenyebut && $ketPembilang === '' && $ketPenyebut === '' && $definisi === '') {
                $hitung['kosong']++;

                continue;
            }

            $indikator = Indikator::query()->tahun($tahun)->where('kode', $kode)->first();
            if ($indikator === null) {
                $this->warn("Baris {$r}: kode {$kode} tidak ada pada tahun {$tahun}.");
                $hitung['tidak_dikenal']++;

                continue;
            }

            if ($indikator->tipe_input !== 'rasio_bulanan' && $adaPenyebut) {
                $this->warn("Baris {$r}: {$kode} bukan indikator rasio, penyebut tetap/Ya-Tidak tidak dipakai.");
                $hitung['bukan_rasio']++;
            }

            $rasio = $indikator->tipe_input === 'rasio_bulanan';
            if ($rasio && $yaTidak) {
                $indikator->ya_tidak = true;
            } elseif ($rasio && $tetap !== null && $tetap > 0) {
                $indikator->penyebut_tetap = round($tetap, 2);
            }
            if ($ketPembilang !== '') {
                $indikator->pembilang_ket = Str::limit($ketPembilang, 250, '…');
            }
            if ($ketPenyebut !== '') {
                $indikator->penyebut_ket = Str::limit($ketPenyebut, 250, '…');
            }
            if ($definisi !== '') {
                $indikator->definisi = Str::limit($definisi, 5000, '…');
            }

            if ($indikator->isDirty()) {
                $indikator->save();
                $diisi[] = $kode;
                $hitung['diisi']++;
            }
        }

        if ($diisi !== []) {
            Catat::tulis('impor', 'indikator', null, ['sumber' => 'Templat penyebut '.$tahun, 'indikator' => $diisi]);
        }

        $this->info("Selesai: {$hitung['diisi']} indikator diperbarui, {$hitung['kosong']} baris masih kosong, "
            ."{$hitung['tidak_dikenal']} kode tidak dikenal, {$hitung['bukan_rasio']} bukan indikator rasio.");

        return self::SUCCESS;
    }
}
