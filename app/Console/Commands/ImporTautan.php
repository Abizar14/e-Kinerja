<?php

namespace App\Console\Commands;

use App\Models\Kelompok;
use App\Models\Tautan;
use App\Support\Catat;
use Illuminate\Console\Command;

/**
 * Impor daftar tautan pelaporan dari berkas JSON.
 *
 * Bentuk berkas: [{klaster?: "K1", bagian?, nama, url, keterangan?, tingkat?, urutan?}]
 * "klaster" berisi kode kelompok (K1-K5, PPI, KP, K3L, UKMP); kosong berarti Umum.
 *
 * Aman diulang: tautan dengan alamat yang sudah ada dilewati, sehingga
 * perubahan yang dibuat lewat aplikasi tidak tertimpa.
 */
class ImporTautan extends Command
{
    protected $signature = 'ekinerja:impor-tautan
                            {berkas? : Berkas JSON (bawaan: database/seed/tautan.json)}';

    protected $description = 'Impor daftar tautan web pelaporan dari berkas JSON';

    public function handle(): int
    {
        $berkas = $this->argument('berkas') ?: database_path('seed/tautan.json');

        if (! is_file($berkas)) {
            $this->error("Berkas {$berkas} tidak ditemukan.");

            return self::FAILURE;
        }

        $isi = json_decode((string) file_get_contents($berkas), true);

        if (! is_array($isi)) {
            $this->error('Isi berkas bukan JSON yang sah: '.json_last_error_msg());

            return self::FAILURE;
        }

        $petaKelompok = Kelompok::query()->pluck('id', 'kode')->all();
        $hitung = ['baru' => 0, 'sudah_ada' => 0, 'dilewati' => 0];

        foreach ($isi as $nomor => $baris) {
            $url = trim((string) ($baris['url'] ?? ''));
            $nama = trim((string) ($baris['nama'] ?? ''));
            $skema = strtolower((string) parse_url($url, PHP_URL_SCHEME));

            if ($nama === '' || ! in_array($skema, ['http', 'https'], true) || ! filter_var($url, FILTER_VALIDATE_URL)) {
                $this->warn('Baris '.($nomor + 1).' dilewati: nama kosong atau alamat bukan http/https ('.$url.').');
                $hitung['dilewati']++;

                continue;
            }

            $kode = $baris['klaster'] ?? null;
            if ($kode !== null && ! isset($petaKelompok[$kode])) {
                $this->warn("Baris ".($nomor + 1).": klaster '{$kode}' tidak dikenal, dimasukkan ke Umum.");
            }

            $tingkat = $baris['tingkat'] ?? null;

            $tautan = Tautan::query()->firstOrCreate(['url' => $url], [
                'kelompok_id' => $kode === null ? null : ($petaKelompok[$kode] ?? null),
                'bagian' => $baris['bagian'] ?? null,
                'nama' => mb_substr($nama, 0, 150),
                'keterangan' => isset($baris['keterangan']) ? mb_substr((string) $baris['keterangan'], 0, 255) : null,
                'tingkat' => array_key_exists((string) $tingkat, Tautan::TINGKAT) ? $tingkat : null,
                'urutan' => (int) ($baris['urutan'] ?? $nomor + 1),
                'aktif' => true,
            ]);

            $tautan->wasRecentlyCreated ? $hitung['baru']++ : $hitung['sudah_ada']++;
        }

        if ($hitung['baru'] > 0) {
            Catat::tulis('impor', 'tautan', null, $hitung);
        }

        $this->info("Selesai: {$hitung['baru']} tautan baru, {$hitung['sudah_ada']} sudah ada (tidak diubah), {$hitung['dilewati']} dilewati.");

        return self::SUCCESS;
    }
}
