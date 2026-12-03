<?php

namespace Database\Seeders;

use App\Models\Capaian;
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
 *   mutu         [{kode, kelompok, jenis_pelayanan, nama, pj:[...], pj_teks, profil, target, operator,
 *                  bulanan?:[12 persen|null], analisa?, rtl?}]
 *   spm          [{tahun, kode_spm, nama, target, sasaran_riil, sasaran_dkk, bulanan:[12 angka|null]}]
 *
 * Bagian spm dan mutu dapat dibuat langsung dari file Excel dengan
 * tools/excel_ke_data_awal.py.
 */
class DataAwalSeeder extends Seeder
{
    public const SUMBER_BOK = 'Rekap frekuensi petugas BOK Oktober 2026';

    /** Kelompok dihafal agar tidak berulang query. */
    private array $petaKelompok = [];

    /** Catatan jumlah untuk ditampilkan di akhir. */
    private array $hitung = [];

    /**
     * Bila false, angka bulan yang sudah diisi atau diverifikasi lewat
     * aplikasi tidak ditimpa oleh angka impor.
     */
    private bool $timpaIsianAplikasi = false;

    /**
     * Impor bagian SPM dan mutu saja (dipakai perintah ekinerja:impor-excel).
     * Data pegawai, akun, dan posyandu tidak disentuh.
     *
     * @return array<string, int> jumlah yang disimpan
     */
    public function imporSpmMutu(array $spm, array $mutu, bool $timpaIsianAplikasi = false): array
    {
        $this->petaKelompok = Kelompok::query()->pluck('id', 'kode')->all();
        $this->timpaIsianAplikasi = $timpaIsianAplikasi;
        $this->hitung = [];

        $this->isiMutu($mutu);
        $this->isiSpm($spm);

        return $this->hitung;
    }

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
                ['tahun' => (int) ($baris['tahun'] ?? 2026), 'kode' => $kode],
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
                    'catatan_status' => 'Diimpor dari REKAP Indikator Mutu '.($baris['tahun'] ?? 2026).'. PJ tertulis: '.$pjTeks,
                    'urutan' => $urutan + 1,
                    'aktif' => true,
                ]
            );

            $indikator->aturLabel(['MUTU']);
            // Tanpa kunci "pj", PJ yang sudah diatur di aplikasi dibiarkan.
            if (array_key_exists('pj', $baris)) {
                $indikator->pj()->sync($this->idPegawai((array) $baris['pj'], 'PJ indikator mutu '.$kode));
            }

            if (isset($baris['bulanan'])) {
                $this->simpanPersenMutu($indikator, (array) $baris['bulanan'], $baris['analisa'] ?? null, $baris['rtl'] ?? null);
            }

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
                    'target' => $this->targetSpm($baris['target'] ?? null),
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

    /** Excel SPM menulis target 100% sebagai angka 1. */
    private function targetSpm(mixed $target): float
    {
        $angka = Angka::parse($target);

        if ($angka === null) {
            return 100.0;
        }

        return $angka > 0 && $angka <= 1 ? $angka * 100 : $angka;
    }

    /**
     * Angka bulanan dari data lama disimpan di capaian_awal (arsip impor)
     * dan langsung di tabel capaian, supaya rekap SPM sama dengan Excel
     * tanpa harus menjalankan ekinerja:pindah-capaian-awal lebih dulu.
     */
    private function simpanBulanan(Indikator $indikator, array $bulanan, string $sumber): void
    {
        foreach (array_slice(array_values($bulanan), 0, 12) as $urutan => $nilai) {
            $angka = Angka::parse($nilai);

            CapaianAwal::updateOrCreate(
                ['indikator_id' => $indikator->id, 'bulan' => $urutan + 1],
                ['nilai' => $angka, 'sumber' => $sumber]
            );

            $this->tambah('capaian_awal');

            $capaian = Capaian::firstOrNew(['indikator_id' => $indikator->id, 'bulan' => $urutan + 1]);

            if ($this->sudahDiisiLewatAplikasi($capaian)) {
                $this->tambah('dilewati_isian_aplikasi');

                continue;
            }

            if ($angka === null) {
                $this->hapusAngkaImporLama($capaian);

                continue;
            }

            $capaian->pembilang = $angka;
            $capaian->hitungNilai($indikator);
            $capaian->status = 'terkirim';
            $capaian->save();

            $this->tambah('capaian');
        }
    }

    /**
     * Excel mutu hanya berisi persen per bulan (tanpa pembilang dan
     * penyebut), jadi yang disimpan adalah nilainya saja. Analisa dan RTL
     * Excel ditempel pada bulan terakhir yang terisi.
     */
    private function simpanPersenMutu(Indikator $indikator, array $bulanan, ?string $analisa, ?string $rtl): void
    {
        $terakhir = null;

        foreach (array_slice(array_values($bulanan), 0, 12) as $urutan => $nilai) {
            $angka = Angka::parse($nilai);
            $capaian = Capaian::firstOrNew(['indikator_id' => $indikator->id, 'bulan' => $urutan + 1]);

            if ($this->sudahDiisiLewatAplikasi($capaian)) {
                $this->tambah('dilewati_isian_aplikasi');

                continue;
            }

            if ($angka === null) {
                $this->hapusAngkaImporLama($capaian);

                continue;
            }

            $capaian->pembilang = null;
            $capaian->penyebut = null;
            $capaian->nilai = round($angka, 2);
            $capaian->status = 'terkirim';
            $capaian->save();

            $terakhir = $capaian;
            $this->tambah('capaian_mutu');
        }

        if ($terakhir !== null && ($analisa || $rtl)) {
            $terakhir->analisa = $analisa;
            $terakhir->rtl = $rtl;
            $terakhir->save();
        }
    }

    /** Angka yang diisi PJ atau sudah diverifikasi lewat aplikasi tidak ditimpa impor. */
    private function sudahDiisiLewatAplikasi(Capaian $capaian): bool
    {
        if (! $capaian->exists || $this->timpaIsianAplikasi) {
            return false;
        }

        return $capaian->diisi_oleh !== null
            || $capaian->terkunci
            || $capaian->status === 'terverifikasi';
    }

    /** Bulan yang kini kosong di Excel tidak boleh menyisakan angka impor sebelumnya. */
    private function hapusAngkaImporLama(Capaian $capaian): void
    {
        if ($capaian->exists) {
            $capaian->delete();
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
