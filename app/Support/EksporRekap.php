<?php

namespace App\Support;

use App\Models\Indikator;
use App\Models\Setting;

/**
 * Susun berkas Excel rekap SPM, indikator mutu, dan PKP satu tahun.
 *
 * Tata letaknya meniru berkas Excel lama puskesmas (Januari-Desember,
 * total, persen terhadap sasaran) supaya mudah dibandingkan dan dikirim
 * ke Dinas Kesehatan. Angkanya diambil dari rumus yang sama dengan
 * halaman rekap.
 */
class EksporRekap
{
    public const JENIS = [
        'spm' => 'Standar Pelayanan Minimal',
        'mutu' => 'Indikator Mutu',
        'pkp' => 'Penilaian Kinerja Puskesmas',
    ];

    /** Warna latar ala Excel. */
    private const WARNA = [
        'kepala' => 'D9EFEA',
        'kelompok' => 'EEF3F2',
        'tercapai' => 'C6EFCE',
        'baik' => 'C6EFCE',
        'mendekati' => 'FFEB9C',
        'cukup' => 'FFEB9C',
        'kurang' => 'FFC7CE',
    ];

    private const NAMA_STATUS = [
        'tercapai' => 'Tercapai',
        'mendekati' => 'Mendekati',
        'kurang' => 'Kurang',
    ];

    private const KEPALA = ['tebal' => true, 'isi' => self::WARNA['kepala'], 'garis' => true, 'bungkus' => true, 'rata' => 'center'];

    private const SEL = ['garis' => true];

    private const TEKS = ['garis' => true, 'bungkus' => true];

    private const PERSEN = ['garis' => true, 'format' => '0.00'];

    // Format umum: bilangan bulat tampil tanpa desimal, pecahan tetap terbaca.
    private const JUMLAH = ['garis' => true];

    public function __construct(private readonly int $tahun) {}

    public function buat(string $jenis): TulisXlsx
    {
        return match ($jenis) {
            'spm' => $this->spm(),
            'mutu' => $this->mutu(),
            'pkp' => $this->pkp(),
        };
    }

    public function namaBerkas(string $jenis): string
    {
        $nama = \Illuminate\Support\Str::slug('Rekap '.strtoupper($jenis).' '.$this->tahun.' '.Setting::namaPuskesmas());

        return ($nama !== '' ? $nama : 'rekap').'.xlsx';
    }

    /** Judul lembar: baris 1-2 lalu satu baris kosong. */
    private function judul(TulisXlsx $x, string $judul, int $kolom): void
    {
        $x->baris([$judul], ['tebal' => true, 'ukuran' => 14]);
        $x->gabung('A1:'.TulisXlsx::kolom($kolom).'1');
        $x->baris([Setting::namaPuskesmas().' · diunduh dari e-Kinerja '.now(config('ekinerja.zona_waktu'))->translatedFormat('j F Y H:i')
            .'. Angka yang belum diverifikasi Tim Mutu dapat berubah.'], ['miring' => true, 'warna' => '5F6B6A']);
        $x->gabung('A2:'.TulisXlsx::kolom($kolom).'2');
        $x->baris();
    }

    private static function sel(mixed $nilai, array $gaya): array
    {
        return ['nilai' => $nilai, 'gaya' => $gaya];
    }

    /** Sel status berwarna. */
    private static function status(?string $status): array
    {
        return self::sel(self::NAMA_STATUS[$status] ?? 'Belum dinilai',
            self::SEL + ['isi' => self::WARNA[$status] ?? null, 'rata' => 'center']);
    }

    private static function angka(mixed $nilai): ?float
    {
        return $nilai === null || $nilai === '' ? null : (float) $nilai;
    }

    private static function pj(Indikator $indikator): string
    {
        return $indikator->pj->pluck('nama')->implode(', ');
    }

    /** Angka bulanan untuk satu baris: persen (rasio) atau jumlah (kumulatif). */
    private static function bulanan(array $bulanan, bool $persen, ?Indikator $warnai = null): array
    {
        $sel = [];
        foreach (range(1, 12) as $b) {
            $isi = $bulanan[$b];
            $angka = $isi['ada'] ? self::angka($persen ? $isi['nilai'] : ($isi['pembilang'] ?? $isi['nilai'])) : null;
            $gaya = $persen ? self::PERSEN : self::JUMLAH;

            if ($warnai !== null && $angka !== null) {
                $gaya['isi'] = self::WARNA[Rekap::status($warnai, $angka)] ?? null;
            }

            $sel[] = self::sel($angka, $gaya);
        }

        return $sel;
    }

    private static function kepalaBulan(): array
    {
        return array_map(fn ($b) => Bulan::singkat($b), range(1, 12));
    }

    public function spm(): TulisXlsx
    {
        $x = new TulisXlsx();
        $lebar = [5, 9, 48, 9, 11, 11, 10, ...array_fill(0, 12, 8), 10, 10, 10, 12, 22, 40, 40];
        $x->lembar('SPM '.$this->tahun, $lebar);
        $this->judul($x, 'REKAP STANDAR PELAYANAN MINIMAL (SPM) TAHUN '.$this->tahun, count($lebar));

        $x->baris(['No', 'Kode', 'Indikator', 'Satuan', 'Sasaran DKK', 'Sasaran riil', 'Target',
            ...self::kepalaBulan(), 'Total', '% thd sasaran riil', '% thd sasaran DKK', 'Status', 'PJ',
            'Analisa terakhir', 'Rencana tindak lanjut'], self::KEPALA, 32);
        $x->bekukan(4, 3);

        $baris = DataRekap::indikator($this->tahun, 'SPM');
        foreach ($baris as $no => $r) {
            $ind = $r['indikator'];
            $rasio = $ind->tipe_input === 'rasio_bulanan';
            $analisa = $r['analisa_terakhir'];

            $x->baris([
                self::sel($no + 1, self::SEL + ['rata' => 'center']),
                self::sel($ind->kode, self::SEL),
                self::sel($ind->nama, self::TEKS),
                self::sel($ind->satuan, self::SEL),
                self::sel($rasio ? null : self::angka($ind->sasaran_dkk), self::JUMLAH),
                self::sel($rasio ? null : self::angka($ind->sasaran_riil), self::JUMLAH),
                self::sel($ind->teksTarget(), self::SEL + ['rata' => 'center']),
                ...self::bulanan($r['bulanan'], $rasio, $rasio ? $ind : null),
                self::sel($r['total'], ($rasio ? self::PERSEN : self::JUMLAH) + ['tebal' => true]),
                self::sel($rasio ? null : $r['persen_riil'], self::PERSEN),
                self::sel($rasio ? null : $r['persen_dkk'], self::PERSEN),
                self::status(Rekap::status($ind, DataRekap::angkaSpm($r))),
                self::sel(self::pj($ind), self::TEKS),
                self::sel($analisa ? Bulan::nama($analisa['bulan']).': '.$analisa['analisa'] : null, self::TEKS),
                self::sel($analisa['rtl'] ?? null, self::TEKS),
            ]);
        }

        if ($baris === []) {
            $x->baris(['Belum ada indikator SPM pada tahun ini.']);
        }

        $x->baris();
        $x->baris(['Keterangan: indikator jumlah (orang) diisi angka layanan per bulan; % = total setahun ÷ sasaran × 100. '
            .'Indikator persen diisi persen per bulan; total = Σ pembilang ÷ Σ penyebut.'], ['miring' => true, 'warna' => '5F6B6A']);

        return $x;
    }

    public function mutu(): TulisXlsx
    {
        $x = new TulisXlsx();
        $lebar = [5, 11, 50, 10, ...array_fill(0, 12, 8), 10, 12, 22, 40, 40];
        $x->lembar('Mutu '.$this->tahun, $lebar);
        $this->judul($x, 'REKAP INDIKATOR MUTU TAHUN '.$this->tahun, count($lebar));

        $x->baris(['No', 'Kode', 'Indikator', 'Target', ...self::kepalaBulan(), 'Setahun',
            'Status', 'PJ', 'Analisa terakhir', 'Rencana tindak lanjut'], self::KEPALA, 30);
        $x->bekukan(4, 3);

        $baris = DataRekap::indikator($this->tahun, 'MUTU');
        $kelompok = DataRekap::mutuPerKelompok($baris);

        foreach ($kelompok as $judul => $isi) {
            $nomor = $x->baris([$judul], ['tebal' => true, 'isi' => self::WARNA['kelompok'], 'garis' => true]);
            $x->gabung('A'.$nomor.':'.TulisXlsx::kolom(count($lebar)).$nomor);

            foreach ($isi as $no => $r) {
                $ind = $r['indikator'];
                $rasio = $ind->tipe_input === 'rasio_bulanan';
                $analisa = $r['analisa_terakhir'];

                $x->baris([
                    self::sel($no + 1, self::SEL + ['rata' => 'center']),
                    self::sel($ind->kode, self::SEL),
                    self::sel($ind->nama, self::TEKS),
                    self::sel($ind->teksTarget(), self::SEL + ['rata' => 'center']),
                    ...self::bulanan($r['bulanan'], $rasio, $ind),
                    self::sel($r['total'], ($rasio ? self::PERSEN : self::JUMLAH) + ['tebal' => true]),
                    self::status(Rekap::status($ind, $r['total'])),
                    self::sel(self::pj($ind), self::TEKS),
                    self::sel($analisa ? Bulan::nama($analisa['bulan']).': '.$analisa['analisa'] : null, self::TEKS),
                    self::sel($analisa['rtl'] ?? null, self::TEKS),
                ]);
            }
        }

        if ($baris === []) {
            $x->baris(['Belum ada indikator mutu pada tahun ini.']);
        }

        // Lembar kedua: pembilang dan penyebut tiap bulan, untuk pemeriksaan.
        $lebar = [5, 11, 50, ...array_fill(0, 26, 7)];
        $x->lembar('Pembilang-penyebut', $lebar);
        $this->judul($x, 'PEMBILANG (N) DAN PENYEBUT (D) INDIKATOR MUTU TAHUN '.$this->tahun, count($lebar));

        $kepala = ['No', 'Kode', 'Indikator'];
        foreach (range(1, 12) as $b) {
            array_push($kepala, Bulan::singkat($b), null);
        }
        array_push($kepala, 'Jumlah', null);
        $x->baris($kepala, self::KEPALA);
        $x->baris(['', '', '', ...array_merge(...array_fill(0, 13, ['N', 'D']))], self::KEPALA);
        foreach (['A', 'B', 'C'] as $k) {
            $x->gabung($k.'4:'.$k.'5');
        }
        for ($i = 0; $i < 13; $i++) {
            $x->gabung(TulisXlsx::kolom(4 + $i * 2).'4:'.TulisXlsx::kolom(5 + $i * 2).'4');
        }
        $x->bekukan(5, 3);

        foreach ($kelompok as $judul => $isi) {
            $nomor = $x->baris([$judul], ['tebal' => true, 'isi' => self::WARNA['kelompok'], 'garis' => true]);
            $x->gabung('A'.$nomor.':'.TulisXlsx::kolom(count($lebar)).$nomor);

            foreach ($isi as $no => $r) {
                $sel = [
                    self::sel($no + 1, self::SEL + ['rata' => 'center']),
                    self::sel($r['indikator']->kode, self::SEL),
                    self::sel($r['indikator']->nama, self::TEKS),
                ];
                foreach (range(1, 12) as $b) {
                    $isiBulan = $r['bulanan'][$b];
                    $sel[] = self::sel($isiBulan['ada'] ? self::angka($isiBulan['pembilang']) : null, self::JUMLAH);
                    $sel[] = self::sel($isiBulan['ada'] ? self::angka($isiBulan['penyebut']) : null, self::JUMLAH);
                }
                $sel[] = self::sel($r['jumlah_pembilang'], self::JUMLAH + ['tebal' => true]);
                $sel[] = self::sel($r['jumlah_penyebut'], self::JUMLAH + ['tebal' => true]);
                $x->baris($sel);
            }
        }

        return $x;
    }

    public function pkp(): TulisXlsx
    {
        $rekap = RekapPkp::susun($this->tahun);
        $manajemen = RekapPkp::manajemen($this->tahun);
        $x = new TulisXlsx();

        // Lembar ringkasan.
        $x->lembar('Ringkasan', [42, 16, 12, 14]);
        $this->judul($x, 'PENILAIAN KINERJA PUSKESMAS (PKP) TAHUN '.$this->tahun, 4);

        if ($manajemen['kelompok'] !== []) {
            $x->baris(['Klaster 1 - Manajemen', 'Variabel dinilai', 'Nilai (0-10)', 'Kategori'], self::KEPALA);
            $x->baris([
                self::sel('Klaster 1 - Manajemen', self::TEKS + ['tebal' => true]),
                self::sel($manajemen['dinilai'].' dari '.$manajemen['jumlah'], self::SEL + ['rata' => 'center']),
                self::sel($manajemen['nilai'], self::PERSEN + ['tebal' => true]),
                self::sel(RekapPkp::namaKategori($manajemen['kategori']), self::SEL + ['isi' => self::WARNA[$manajemen['kategori']] ?? null, 'rata' => 'center']),
            ]);
            foreach ($manajemen['kelompok'] as $kel) {
                $x->baris([
                    self::sel($kel['judul'], self::TEKS + ['indentasi' => 1]),
                    self::sel($kel['dinilai'].' dari '.$kel['jumlah'], self::SEL + ['rata' => 'center']),
                    self::sel($kel['nilai'], self::PERSEN),
                    self::sel(RekapPkp::namaKategori($kel['kategori']), self::SEL + ['isi' => self::WARNA[$kel['kategori']] ?? null, 'rata' => 'center']),
                ]);
            }
            $x->baris();
        }

        $x->baris(['Klaster', 'Indikator dinilai', 'Nilai (%)', 'Kategori'], self::KEPALA);
        foreach ($rekap['klaster'] as $k) {
            $x->baris([
                self::sel($k['judul'], self::TEKS + ['tebal' => true]),
                self::sel($k['dinilai'].' dari '.$k['jumlah'], self::SEL + ['rata' => 'center']),
                self::sel($k['nilai'], self::PERSEN + ['tebal' => true]),
                self::sel(RekapPkp::namaKategori($k['kategori']), self::SEL + ['isi' => self::WARNA[$k['kategori']] ?? null, 'rata' => 'center']),
            ]);
            foreach ($k['anak'] as $v) {
                $x->baris([
                    self::sel($v['judul'], self::TEKS + ['indentasi' => 1]),
                    self::sel($v['dinilai'].' dari '.$v['jumlah'], self::SEL + ['rata' => 'center']),
                    self::sel($v['nilai'], self::PERSEN),
                    self::sel(RekapPkp::namaKategori($v['kategori']), self::SEL + ['isi' => self::WARNA[$v['kategori']] ?? null, 'rata' => 'center']),
                ]);
            }
        }
        $x->baris([
            self::sel('Rata-rata semua klaster', self::SEL + ['tebal' => true, 'isi' => self::WARNA['kepala']]),
            self::sel($rekap['dinilai'].' dari '.$rekap['jumlah'], self::SEL + ['rata' => 'center', 'isi' => self::WARNA['kepala']]),
            self::sel($rekap['nilai'], self::PERSEN + ['tebal' => true, 'isi' => self::WARNA['kepala']]),
            self::sel(RekapPkp::namaKategori($rekap['kategori']), self::SEL + ['isi' => self::WARNA[$rekap['kategori']] ?? null, 'rata' => 'center']),
        ]);
        $x->baris();
        $batas = (array) config('ekinerja.pkp.kategori');
        $x->baris(['Kategori: Baik > '.($batas['baik'] ?? 91).'%, Cukup '.($batas['cukup'] ?? 81).'–'.($batas['baik'] ?? 91).'%, Kurang < '.($batas['cukup'] ?? 81).'%. '
            .'Cakupan di atas 100% dihitung 100. Indikator tanpa sasaran/target tidak ikut dirata-rata.'], ['miring' => true, 'warna' => '5F6B6A']);

        if ($manajemen['kelompok'] !== []) {
            $this->lembarManajemen($x, $manajemen);
        }

        // Satu lembar per klaster.
        $lebar = [5, 52, 11, 9, 11, ...array_fill(0, 12, 8), 11, 14, 11, 10, 11, 40, 40];
        foreach ($rekap['klaster'] as $k) {
            $x->lembar($k['kode'] === 'UKMP' ? 'UKM Pengembangan' : $k['judul'], $lebar);
            $this->judul($x, 'PKP '.mb_strtoupper($k['judul']).' TAHUN '.$this->tahun, count($lebar));
            $x->baris(['No', 'Uraian', 'Sasaran', 'Target (%)', 'Target sasaran (T)', ...self::kepalaBulan(),
                'Capaian (H)', 'Rumus H', 'Cakupan (%)', 'Nilai', 'Kategori', 'Analisa / hambatan', 'Rencana tindak lanjut'], self::KEPALA, 30);
            $x->bekukan(4, 2);

            $no = 0;
            $this->simpulPkp($x, $k, 0, $no);
        }

        return $x;
    }

    /** Lembar Klaster 1: skor 0/4/7/10 per variabel per bulan. */
    private function lembarManajemen(TulisXlsx $x, array $manajemen): void
    {
        $lebar = [5, 56, ...array_fill(0, 12, 6), 9, 12, 40, 40];
        $x->lembar('Klaster 1 - Manajemen', $lebar);
        $this->judul($x, 'PKP KLASTER 1 - MANAJEMEN TAHUN '.$this->tahun, count($lebar));
        $x->baris(['No', 'Kelompok / variabel', ...self::kepalaBulan(), 'Skor', 'Kategori', 'Bukti / analisa', 'Rencana tindak lanjut'], self::KEPALA, 30);
        $x->bekukan(4, 2);

        $kelompok = ['tebal' => true, 'isi' => self::WARNA['kelompok'], 'garis' => true];
        $warnaSkor = fn (?float $skor) => match (true) {
            $skor === null => null,
            $skor >= 10 => self::WARNA['tercapai'],
            $skor >= 7 => self::WARNA['mendekati'],
            default => self::WARNA['kurang'],
        };

        $no = 0;
        foreach ($manajemen['kelompok'] as $kel) {
            $x->baris([
                self::sel(null, $kelompok),
                self::sel($kel['judul'].' ('.$kel['dinilai'].' dari '.$kel['jumlah'].' dinilai)', $kelompok + ['bungkus' => true]),
                ...array_fill(0, 12, self::sel(null, $kelompok)),
                self::sel($kel['nilai'], $kelompok + ['format' => '0.00']),
                self::sel(RekapPkp::namaKategori($kel['kategori']), $kelompok + ['isi' => self::WARNA[$kel['kategori']] ?? self::WARNA['kelompok'], 'rata' => 'center']),
                self::sel(null, $kelompok),
                self::sel(null, $kelompok),
            ]);

            $subLalu = null;
            foreach ($kel['indikator'] as $v) {
                if ($v['sub'] !== null && $v['sub'] !== $subLalu) {
                    $x->baris([null, self::sel($v['sub'], ['tebal' => true, 'miring' => true, 'indentasi' => 1])]);
                }
                $subLalu = $v['sub'];

                $bulan = [];
                foreach ($v['bulanan'] as $skor) {
                    $bulan[] = self::sel($skor, self::SEL + ['rata' => 'center', 'isi' => $warnaSkor($skor)]);
                }

                $x->baris([
                    self::sel(++$no, self::SEL + ['rata' => 'center']),
                    self::sel($v['indikator']->nama.' ('.$v['indikator']->kode.')', self::TEKS + ['indentasi' => $v['sub'] !== null ? 2 : 1]),
                    ...$bulan,
                    self::sel($v['skor'], self::SEL + ['tebal' => true, 'rata' => 'center', 'isi' => $warnaSkor($v['skor'])]),
                    self::sel($v['skor'] === null ? 'Belum dinilai' : null, self::TEKS),
                    self::sel($v['analisa'], self::TEKS),
                    self::sel($v['rtl'], self::TEKS),
                ]);
            }
        }

        $x->baris([
            self::sel(null, self::SEL + ['isi' => self::WARNA['kepala']]),
            self::sel('Nilai Klaster 1 (rata-rata kelompok)', self::SEL + ['tebal' => true, 'isi' => self::WARNA['kepala']]),
            ...array_fill(0, 12, self::sel(null, self::SEL + ['isi' => self::WARNA['kepala']])),
            self::sel($manajemen['nilai'], self::PERSEN + ['tebal' => true, 'isi' => self::WARNA['kepala']]),
            self::sel(RekapPkp::namaKategori($manajemen['kategori']), self::SEL + ['isi' => self::WARNA[$manajemen['kategori']] ?? null, 'rata' => 'center']),
        ]);
        $x->baris();
        $batas = (array) config('ekinerja.pkp.manajemen');
        $x->baris([null, 'Skor variabel = skor bulan terakhir yang diisi. Kategori: Baik > '.($batas['baik'] ?? 8.5)
            .', Cukup '.($batas['cukup'] ?? 5.5).'–'.($batas['baik'] ?? 8.5).', Kurang < '.($batas['cukup'] ?? 5.5).'.'], ['miring' => true, 'warna' => '5F6B6A']);
    }

    private function simpulPkp(TulisXlsx $x, array $simpul, int $tingkat, int &$no): void
    {
        $kelompok = ['tebal' => true, 'isi' => self::WARNA['kelompok'], 'garis' => true];

        $x->baris([
            self::sel(null, $kelompok),
            self::sel($simpul['judul'], $kelompok + ['bungkus' => true, 'indentasi' => $tingkat]),
            ...array_fill(0, 3 + 12, self::sel(null, $kelompok)),
            self::sel($simpul['dinilai'].'/'.$simpul['jumlah'], $kelompok + ['rata' => 'center']),
            self::sel(null, $kelompok),
            self::sel(null, $kelompok),
            self::sel($simpul['nilai'], $kelompok + ['format' => '0.00']),
            self::sel(RekapPkp::namaKategori($simpul['kategori']), $kelompok + ['isi' => self::WARNA[$simpul['kategori']] ?? self::WARNA['kelompok'], 'rata' => 'center']),
            self::sel(null, $kelompok),
            self::sel(null, $kelompok),
        ]);

        foreach ($simpul['anak'] as $anak) {
            $this->simpulPkp($x, $anak, $tingkat + 1, $no);
        }

        foreach ($simpul['indikator'] as $b) {
            $ind = $b['indikator'];
            $analisa = $b['analisa_terakhir'];

            $x->baris([
                self::sel(++$no, self::SEL + ['rata' => 'center']),
                self::sel($ind->nama.($b['spm'] ? ' (angka dari '.$ind->kode.')' : ''), self::TEKS + ['indentasi' => $tingkat + 1]),
                self::sel($b['sasaran'], self::JUMLAH),
                self::sel($b['target'] === null ? null : (float) $b['target'], self::PERSEN),
                self::sel($b['target_abs'], self::JUMLAH),
                ...self::bulanan($b['bulanan'], $b['persen']),
                self::sel($b['hasil'], ($b['persen'] ? self::PERSEN : self::JUMLAH) + ['tebal' => true]),
                self::sel(RekapPkp::namaHitung($b['hitung']), self::TEKS),
                self::sel($b['cakupan'], self::PERSEN),
                self::sel($b['nilai'], self::PERSEN + ['tebal' => true]),
                self::sel($b['alasan'] ?? RekapPkp::namaKategori($b['kategori']),
                    self::TEKS + ['isi' => self::WARNA[$b['kategori']] ?? null, 'rata' => $b['alasan'] ? null : 'center']),
                self::sel($analisa['analisa'] ?? null, self::TEKS),
                self::sel($analisa['rtl'] ?? null, self::TEKS),
            ]);
        }
    }
}
