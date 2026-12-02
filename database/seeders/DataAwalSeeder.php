<?php

namespace Database\Seeders;

use App\Models\CapaianAwal;
use App\Models\Indikator;
use App\Models\Kelompok;
use App\Models\Lokasi;
use App\Models\NamaBelumCocok;
use App\Models\Pegawai;
use App\Models\PegawaiAlias;
use App\Support\Angka;
use Illuminate\Database\Seeder;

/**
 * Mengisi data master dari berkas database/seed/data_awal.json
 * (hasil penyalinan file Excel puskesmas).
 *
 * Bentuk berkas:
 *   pegawai      [{no, nama, profesi, alias:[...]}]
 *   belum_cocok  [{alias, keterangan}]
 *   posyandu     [{nama, jenis, pembina:[nama pegawai persis]}]
 *   mutu         [{kode, kelompok, jenis_pelayanan, nama, pj:[...], pj_teks, profil, target, operator}]
 *   spm          [{tahun, kode_spm, nama, target, sasaran_riil, sasaran_dkk, bulanan:[12 angka|null]}]
 */
class DataAwalSeeder extends Seeder
{
    public const SUMBER_BOK = 'Rekap frekuensi petugas BOK Oktober 2026';

    /** Kelompok dihafal agar tidak berulang query. */
    private array $petaKelompok = [];

    /** Catatan jumlah untuk ditampilkan di akhir. */
    private array $hitung = [];

    public function run(): void
    {
        $berkas = (string) config('ekinerja.berkas_data_awal');

        if (! is_file($berkas)) {
            $this->command?->getOutput()->writeln('');
            $this->command?->warn('Berkas data awal tidak ditemukan: '.$berkas);
            $this->command?->warn('Data master pegawai, posyandu, dan indikator dilewati.');
            $this->command?->line('  Salin data_awal.json ke '.$berkas.' lalu jalankan ulang:');
            $this->command?->line('  php artisan migrate:fresh --seed');

            return;
        }

        $isi = json_decode((string) file_get_contents($berkas), true);

        if (! is_array($isi)) {
            throw new \RuntimeException('Berkas data awal bukan JSON yang sah: '.$berkas);
        }

        $this->petaKelompok = Kelompok::query()->pluck('id', 'kode')->all();

        $this->isiPegawai($isi['pegawai'] ?? []);
        $this->isiBelumCocok($isi['belum_cocok'] ?? []);
        $this->isiPosyandu($isi['posyandu'] ?? []);
        $this->isiMutu($isi['mutu'] ?? []);
        $this->isiSpm($isi['spm'] ?? []);

        $this->laporkan();
    }

    // ------------------------------------------------------------------
    // Pegawai dan alias
    // ------------------------------------------------------------------

    private function isiPegawai(array $daftar): void
    {
        foreach ($daftar as $baris) {
            $nama = trim((string) ($baris['nama'] ?? ''));

            if ($nama === '') {
                continue;
            }

            $pegawai = Pegawai::create([
                'nama' => $nama,
                'profesi' => $baris['profesi'] ?? null,
                // Pegawai nomor 1 adalah Kepala Puskesmas.
                'jabatan' => ((int) ($baris['no'] ?? 0)) === 1 ? 'Kepala Puskesmas' : null,
                'aktif' => true,
            ]);

            $this->tambah('pegawai');

            foreach ((array) ($baris['alias'] ?? []) as $alias) {
                $this->tambahAlias($pegawai, (string) $alias);
            }
        }
    }

    /** Satu alias hanya boleh dimiliki satu pegawai. */
    private function tambahAlias(Pegawai $pegawai, string $alias): void
    {
        $alias = trim($alias);

        if ($alias === '') {
            return;
        }

        $pemilik = PegawaiAlias::pemilik($alias);

        if ($pemilik !== null) {
            if ($pemilik->id !== $pegawai->id) {
                $this->catatBelumCocok(
                    $alias,
                    'Alias ini muncul pada dua pegawai: '.$pemilik->nama.' dan '.$pegawai->nama.'.',
                    'Alias ganda pada data awal'
                );
            }

            return;
        }

        $pegawai->alias()->create(['alias' => $alias]);
        $this->tambah('alias');
    }

    // ------------------------------------------------------------------
    // Nama yang belum dikenali
    // ------------------------------------------------------------------

    private function isiBelumCocok(array $daftar): void
    {
        foreach ($daftar as $baris) {
            $alias = trim((string) ($baris['alias'] ?? ''));

            if ($alias === '') {
                continue;
            }

            $this->catatBelumCocok($alias, $baris['keterangan'] ?? null, self::SUMBER_BOK);
        }
    }

    private function catatBelumCocok(string $alias, ?string $keterangan, string $sumber): void
    {
        $sudahAda = NamaBelumCocok::query()
            ->where('alias', $alias)
            ->where('sumber', $sumber)
            ->exists();

        if ($sudahAda) {
            return;
        }

        NamaBelumCocok::create([
            'alias' => $alias,
            'keterangan' => $keterangan,
            'sumber' => $sumber,
            'selesai' => false,
        ]);

        $this->tambah('belum_cocok');
    }

    // ------------------------------------------------------------------
    // Posyandu dan lokasi
    // ------------------------------------------------------------------

    private function isiPosyandu(array $daftar): void
    {
        foreach ($daftar as $baris) {
            $nama = trim((string) ($baris['nama'] ?? ''));

            if ($nama === '') {
                continue;
            }

            $lokasi = Lokasi::updateOrCreate(
                ['nama' => $nama],
                [
                    'jenis' => $baris['jenis'] ?? 'Posyandu',
                    'kelurahan' => $baris['kelurahan'] ?? null,
                    'aktif' => true,
                ]
            );

            $this->tambah('lokasi');

            $idPembina = [];

            foreach ((array) ($baris['pembina'] ?? []) as $namaPembina) {
                $pegawai = Pegawai::cocokkanNama((string) $namaPembina);

                if ($pegawai === null) {
                    $this->catatBelumCocok(
                        trim((string) $namaPembina),
                        'Tertulis sebagai pembina '.$nama.'.',
                        'Daftar pembina posyandu'
                    );

                    continue;
                }

                $idPembina[] = $pegawai->id;
            }

            $lokasi->pembina()->sync(array_unique($idPembina));
        }
    }

    // ------------------------------------------------------------------
    // Indikator mutu
    // ------------------------------------------------------------------

    private function isiMutu(array $daftar): void
    {
        foreach ($daftar as $urutan => $baris) {
            $kode = trim((string) ($baris['kode'] ?? ''));

            if ($kode === '') {
                continue;
            }

            $kodeKelompok = trim((string) ($baris['kelompok'] ?? ''));
            $pjTeks = trim((string) ($baris['pj_teks'] ?? ''));

            $indikator = Indikator::updateOrCreate(
                ['tahun' => 2026, 'kode' => $kode],
                [
                    'nama' => (string) ($baris['nama'] ?? $kode),
                    'kelompok_id' => $this->petaKelompok[$kodeKelompok] ?? null,
                    'jenis_pelayanan' => $baris['jenis_pelayanan'] ?? null,
                    'tipe_input' => 'rasio_bulanan',
                    'satuan' => '%',
                    'target' => Angka::parse($baris['target'] ?? null),
                    'operator' => in_array($baris['operator'] ?? '>=', ['>=', '<='], true)
                        ? $baris['operator']
                        : '>=',
                    'profil' => (bool) ($baris['profil'] ?? false),
                    // K1-K5 adalah indikator mutu tingkat program,
                    // PPI, KP, dan K3L adalah tingkat puskesmas.
                    'tingkat_mutu' => in_array($kodeKelompok, ['K1', 'K2', 'K3', 'K4', 'K5'], true)
                        ? 'program'
                        : 'puskesmas',
                    'status' => 'ditetapkan',
                    'catatan_status' => 'Diimpor dari REKAP Indikator Mutu 2026. PJ tertulis: '.$pjTeks,
                    'urutan' => $urutan + 1,
                    'aktif' => true,
                ]
            );

            $indikator->aturLabel(['MUTU']);
            $indikator->pj()->sync($this->idPegawai((array) ($baris['pj'] ?? []), 'PJ indikator mutu '.$kode));

            $this->tambah('indikator_mutu');
        }
    }

    // ------------------------------------------------------------------
    // Indikator SPM
    // ------------------------------------------------------------------

    private function isiSpm(array $daftar): void
    {
        $petaKelompok = (array) config('ekinerja.spm.kelompok');
        $jugaPkp = (array) config('ekinerja.spm.juga_pkp');

        foreach ($daftar as $baris) {
            $tahun = (int) ($baris['tahun'] ?? 0);
            $nomor = (int) preg_replace('/[^0-9]/', '', (string) ($baris['kode_spm'] ?? ''));

            if ($tahun === 0 || $nomor === 0) {
                continue;
            }

            $kode = 'SPM-'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT);
            $kodeKelompok = $petaKelompok[$nomor] ?? null;

            $indikator = Indikator::updateOrCreate(
                ['tahun' => $tahun, 'kode' => $kode],
                [
                    'nama' => (string) ($baris['nama'] ?? $kode),
                    'kelompok_id' => $kodeKelompok ? ($this->petaKelompok[$kodeKelompok] ?? null) : null,
                    'jenis_pelayanan' => $baris['jenis_pelayanan'] ?? null,
                    'tipe_input' => 'kumulatif_sasaran',
                    'satuan' => 'orang',
                    'pembilang_ket' => 'Jumlah orang yang mendapat pelayanan',
                    'penyebut_ket' => 'Sasaran tahunan',
                    'target' => Angka::parse($baris['target'] ?? null) ?? 100,
                    'operator' => '>=',
                    'sasaran_riil' => Angka::parse($baris['sasaran_riil'] ?? null),
                    'sasaran_dkk' => Angka::parse($baris['sasaran_dkk'] ?? null),
                    'status' => 'ditetapkan',
                    'catatan_status' => 'Diimpor dari rekap SPM '.$tahun.'.',
                    'urutan' => $nomor,
                    'aktif' => true,
                ]
            );

            // Sembilan nomor SPM juga dihitung sebagai indikator PKP.
            $label = ['SPM'];

            if (in_array($nomor, $jugaPkp, true)) {
                $label[] = 'PKP';
            }

            $indikator->aturLabel($label);

            $this->simpanBulanan($indikator, (array) ($baris['bulanan'] ?? []), 'Rekap SPM '.$tahun);
            $this->tambah('indikator_spm');
        }
    }

    /** Angka bulanan dari data lama disimpan untuk dipakai pada Fase 1. */
    private function simpanBulanan(Indikator $indikator, array $bulanan, string $sumber): void
    {
        foreach (array_slice(array_values($bulanan), 0, 12) as $urutan => $nilai) {
            CapaianAwal::updateOrCreate(
                ['indikator_id' => $indikator->id, 'bulan' => $urutan + 1],
                ['nilai' => Angka::parse($nilai), 'sumber' => $sumber]
            );

            $this->tambah('capaian_awal');
        }
    }

    /** Ubah daftar nama menjadi daftar id pegawai; yang tidak cocok dicatat. */
    private function idPegawai(array $nama, string $keterangan): array
    {
        $id = [];

        foreach ($nama as $satu) {
            $pegawai = Pegawai::cocokkanNama((string) $satu);

            if ($pegawai === null) {
                $this->catatBelumCocok(trim((string) $satu), $keterangan, 'PJ indikator pada data awal');

                continue;
            }

            $id[] = $pegawai->id;
        }

        return array_values(array_unique($id));
    }

    private function tambah(string $kunci, int $jumlah = 1): void
    {
        $this->hitung[$kunci] = ($this->hitung[$kunci] ?? 0) + $jumlah;
    }

    private function laporkan(): void
    {
        $this->command?->getOutput()->writeln('');
        $this->command?->info('Data awal selesai dimuat:');

        foreach ($this->hitung as $kunci => $jumlah) {
            $this->command?->line('  '.str_pad($kunci, 16).': '.$jumlah);
        }
    }
}
