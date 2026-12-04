<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis berkas Excel (.xlsx) sederhana tanpa pustaka tambahan.
 *
 * Cukup untuk laporan tabel: beberapa lembar, lebar kolom, sel gabungan,
 * baris/kolom beku, dan gaya sel (tebal, warna isi, garis, format angka,
 * teks terbungkus). Teks selalu disimpan sebagai teks biasa (inlineStr),
 * jadi isian yang diawali "=" tidak pernah dijalankan sebagai rumus.
 *
 * Contoh:
 *   $x = new TulisXlsx();
 *   $x->lembar('SPM', [6, 40, 12]);
 *   $x->baris(['No', 'Indikator', 'Capaian'], ['tebal' => true]);
 *   $x->baris([1, 'ANC', ['nilai' => 87.5, 'gaya' => ['format' => '0.00']]]);
 *   $x->simpan($jalur);
 *
 * Gaya: tebal, miring, ukuran, warna (teks, RRGGBB), isi (latar, RRGGBB),
 * garis (true), format (kode format angka), bungkus (true),
 * rata (left|center|right), indentasi (angka).
 */
class TulisXlsx
{
    /** @var array<int, array{nama: string, xml: string, baris: int, lebar: array, gabung: array, beku: array}> */
    private array $lembar = [];

    private int $aktif = -1;

    private array $font = ['<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'];

    private array $isi = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>'];

    private array $garis = ['<border><left/><right/><top/><bottom/><diagonal/></border>'];

    private array $format = [];

    private array $xf = ['<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'];

    /** Indeks gaya yang sudah pernah dibuat, supaya tidak dobel. */
    private array $cacheGaya = [];

    /** Format angka bawaan Excel yang tidak perlu didaftarkan. */
    private const FORMAT_BAWAAN = ['General' => 0, '0' => 1, '0.00' => 2, '#,##0' => 3, '#,##0.00' => 4, '0%' => 9, '0.00%' => 10];

    /** Mulai lembar baru. $lebar = lebar kolom A, B, C, ... dalam satuan karakter. */
    public function lembar(string $nama, array $lebar = []): self
    {
        $nama = trim(preg_replace('/\s+/', ' ', preg_replace('/[\[\]:*?\/\\\\]/', ' ', $nama))) ?: 'Lembar';
        $nama = mb_substr($nama, 0, 31);

        // Nama lembar harus unik (tanpa membedakan huruf besar-kecil).
        $dasar = $nama;
        $ke = 2;
        while (in_array(mb_strtolower($nama), array_map(fn ($l) => mb_strtolower($l['nama']), $this->lembar), true)) {
            $akhiran = ' ('.$ke++.')';
            $nama = mb_substr($dasar, 0, 31 - mb_strlen($akhiran)).$akhiran;
        }

        $this->lembar[] = ['nama' => $nama, 'xml' => '', 'baris' => 0, 'lebar' => array_values($lebar), 'gabung' => [], 'beku' => [0, 0]];
        $this->aktif = count($this->lembar) - 1;

        return $this;
    }

    /**
     * Tambah satu baris. Sel boleh berupa angka, teks, null (kosong), atau
     * ['nilai' => ..., 'gaya' => [...]]. $gaya berlaku untuk semua sel di
     * baris ini dan ditimpa oleh gaya sel masing-masing.
     *
     * @return int nomor baris (mulai 1)
     */
    public function baris(array $sel = [], array $gaya = [], ?float $tinggi = null): int
    {
        if ($this->aktif < 0) {
            $this->lembar('Lembar 1');
        }

        $lembar = &$this->lembar[$this->aktif];
        $nomor = ++$lembar['baris'];
        $atribut = $tinggi === null ? '' : ' ht="'.$tinggi.'" customHeight="1"';
        $xml = '<row r="'.$nomor.'"'.$atribut.'>';

        foreach (array_values($sel) as $i => $satu) {
            $gayaSel = $gaya;
            $nilai = $satu;
            if (is_array($satu)) {
                $nilai = $satu['nilai'] ?? null;
                $gayaSel = array_merge($gaya, $satu['gaya'] ?? []);
            }

            $xml .= $this->sel(self::kolom($i + 1).$nomor, $nilai, $this->gaya($gayaSel));
        }

        $lembar['xml'] .= $xml.'</row>';

        return $nomor;
    }

    /** Gabungkan sel, mis. "A1:H1". */
    public function gabung(string $rentang): self
    {
        $this->lembar[$this->aktif]['gabung'][] = $rentang;

        return $this;
    }

    /** Bekukan $baris baris teratas dan $kolom kolom terkiri. */
    public function bekukan(int $baris, int $kolom = 0): self
    {
        $this->lembar[$this->aktif]['beku'] = [$baris, $kolom];

        return $this;
    }

    /** Nomor baris terakhir pada lembar aktif. */
    public function barisTerakhir(): int
    {
        return $this->lembar[$this->aktif]['baris'] ?? 0;
    }

    /** Huruf kolom Excel: 1 => A, 27 => AA. */
    public static function kolom(int $nomor): string
    {
        $huruf = '';
        while ($nomor > 0) {
            $sisa = ($nomor - 1) % 26;
            $huruf = chr(65 + $sisa).$huruf;
            $nomor = intdiv($nomor - 1, 26);
        }

        return $huruf;
    }

    /** Tulis berkas .xlsx ke $jalur. */
    public function simpan(string $jalur): void
    {
        if ($this->lembar === []) {
            $this->lembar('Lembar 1');
        }

        $zip = new ZipArchive();
        if ($zip->open($jalur, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Excel tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'</Relationships>');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:creator>e-Kinerja</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.gmdate('Y-m-d\TH:i:s\Z').'</dcterms:created>'
            .'</cp:coreProperties>');
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->styles());

        foreach ($this->lembar as $i => $lembar) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $this->sheet($lembar));
        }

        $zip->close();
    }

    private function sel(string $ref, mixed $nilai, int $gaya): string
    {
        $s = $gaya > 0 ? ' s="'.$gaya.'"' : '';

        if ($nilai === null || $nilai === '') {
            return $gaya > 0 ? '<c r="'.$ref.'"'.$s.'/>' : '';
        }

        if (is_bool($nilai)) {
            $nilai = $nilai ? 1 : 0;
        }

        if (is_int($nilai) || (is_float($nilai) && is_finite($nilai))) {
            return '<c r="'.$ref.'"'.$s.'><v>'.$this->angka($nilai).'</v></c>';
        }

        return '<c r="'.$ref.'"'.$s.' t="inlineStr"><is><t xml:space="preserve">'.self::teks((string) $nilai).'</t></is></c>';
    }

    private function angka(int|float $nilai): string
    {
        if (is_int($nilai)) {
            return (string) $nilai;
        }

        // Titik desimal, tanpa notasi ilmiah untuk angka biasa.
        $teks = rtrim(rtrim(sprintf('%.10F', $nilai), '0'), '.');

        return $teks === '-0' ? '0' : $teks;
    }

    /** Escape XML dan buang karakter yang tidak sah di XML 1.0. */
    public static function teks(string $teks): string
    {
        if (! mb_check_encoding($teks, 'UTF-8')) {
            $teks = mb_convert_encoding($teks, 'UTF-8', 'UTF-8');
        }

        $teks = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $teks) ?? '';
        $teks = mb_substr($teks, 0, 32767);

        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Daftarkan gaya dan kembalikan indeks cellXfs-nya. */
    private function gaya(array $gaya): int
    {
        $gaya = array_filter($gaya, fn ($v) => $v !== null && $v !== false);
        if ($gaya === []) {
            return 0;
        }

        ksort($gaya);
        $kunci = json_encode($gaya);
        if (isset($this->cacheGaya[$kunci])) {
            return $this->cacheGaya[$kunci];
        }

        // Huruf.
        $font = '<font>'
            .(! empty($gaya['tebal']) ? '<b/>' : '')
            .(! empty($gaya['miring']) ? '<i/>' : '')
            .'<sz val="'.($gaya['ukuran'] ?? 11).'"/>'
            .(isset($gaya['warna']) ? '<color rgb="FF'.strtoupper($gaya['warna']).'"/>' : '')
            .'<name val="Calibri"/><family val="2"/></font>';
        $fontId = $this->daftar($this->font, $font);

        // Warna latar.
        $fillId = 0;
        if (isset($gaya['isi'])) {
            $fillId = $this->daftar($this->isi, '<fill><patternFill patternType="solid"><fgColor rgb="FF'
                .strtoupper($gaya['isi']).'"/><bgColor indexed="64"/></patternFill></fill>');
        }

        // Garis tipis abu-abu di keempat sisi.
        $borderId = 0;
        if (! empty($gaya['garis'])) {
            $sisi = fn ($n) => '<'.$n.' style="thin"><color rgb="FFBFBFBF"/></'.$n.'>';
            $borderId = $this->daftar($this->garis, '<border>'.$sisi('left').$sisi('right').$sisi('top').$sisi('bottom').'<diagonal/></border>');
        }

        // Format angka.
        $numFmtId = 0;
        if (isset($gaya['format'])) {
            $kode = (string) $gaya['format'];
            $numFmtId = self::FORMAT_BAWAAN[$kode] ?? null;
            if ($numFmtId === null) {
                $ada = array_search($kode, $this->format, true);
                $numFmtId = $ada === false ? 164 + count($this->format) : $ada;
                $this->format[$numFmtId] = $kode;
            }
        }

        // Perataan.
        $rata = '';
        if (! empty($gaya['garis']) || ! empty($gaya['bungkus']) || isset($gaya['rata']) || isset($gaya['indentasi'])) {
            $rata = '<alignment vertical="top"'
                .(isset($gaya['rata']) ? ' horizontal="'.$gaya['rata'].'"' : (isset($gaya['indentasi']) ? ' horizontal="left"' : ''))
                .(isset($gaya['indentasi']) ? ' indent="'.(int) $gaya['indentasi'].'"' : '')
                .(! empty($gaya['bungkus']) ? ' wrapText="1"' : '')
                .'/>';
        }

        $xf = '<xf numFmtId="'.$numFmtId.'" fontId="'.$fontId.'" fillId="'.$fillId.'" borderId="'.$borderId.'" xfId="0"'
            .($numFmtId ? ' applyNumberFormat="1"' : '')
            .($fontId ? ' applyFont="1"' : '')
            .($fillId ? ' applyFill="1"' : '')
            .($borderId ? ' applyBorder="1"' : '')
            .($rata !== '' ? ' applyAlignment="1">'.$rata.'</xf>' : '/>');

        $this->xf[] = $xf;

        return $this->cacheGaya[$kunci] = count($this->xf) - 1;
    }

    private function daftar(array &$daftar, string $xml): int
    {
        $ada = array_search($xml, $daftar, true);
        if ($ada !== false) {
            return $ada;
        }
        $daftar[] = $xml;

        return count($daftar) - 1;
    }

    private function contentTypes(): string
    {
        $lembar = '';
        foreach (array_keys($this->lembar) as $i) {
            $lembar .= '<Override PartName="/xl/worksheets/sheet'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .$lembar
            .'</Types>';
    }

    private function workbook(): string
    {
        $daftar = '';
        foreach ($this->lembar as $i => $lembar) {
            $daftar .= '<sheet name="'.self::teks($lembar['nama']).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView/></bookViews>'
            .'<sheets>'.$daftar.'</sheets>'
            .'</workbook>';
    }

    private function workbookRels(): string
    {
        $rel = '';
        foreach (array_keys($this->lembar) as $i) {
            $rel .= '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>';
        }
        $rel .= '<Relationship Id="rId'.(count($this->lembar) + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rel.'</Relationships>';
    }

    private function styles(): string
    {
        $format = '';
        foreach ($this->format as $id => $kode) {
            $format .= '<numFmt numFmtId="'.$id.'" formatCode="'.self::teks($kode).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .($format !== '' ? '<numFmts count="'.count($this->format).'">'.$format.'</numFmts>' : '')
            .'<fonts count="'.count($this->font).'">'.implode('', $this->font).'</fonts>'
            .'<fills count="'.count($this->isi).'">'.implode('', $this->isi).'</fills>'
            .'<borders count="'.count($this->garis).'">'.implode('', $this->garis).'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($this->xf).'">'.implode('', $this->xf).'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function sheet(array $lembar): string
    {
        [$bekuBaris, $bekuKolom] = $lembar['beku'];
        $pane = '';
        if ($bekuBaris > 0 || $bekuKolom > 0) {
            $panel = match (true) {
                $bekuBaris > 0 && $bekuKolom > 0 => 'bottomRight',
                $bekuBaris > 0 => 'bottomLeft',
                default => 'topRight',
            };
            $pane = '<pane'
                .($bekuKolom > 0 ? ' xSplit="'.$bekuKolom.'"' : '')
                .($bekuBaris > 0 ? ' ySplit="'.$bekuBaris.'"' : '')
                .' topLeftCell="'.self::kolom($bekuKolom + 1).($bekuBaris + 1).'" activePane="'.$panel.'" state="frozen"/>'
                .'<selection pane="'.$panel.'"/>';
        }

        $kolom = '';
        foreach ($lembar['lebar'] as $i => $lebar) {
            if ($lebar) {
                $kolom .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$lebar.'" customWidth="1"/>';
            }
        }

        $gabung = '';
        foreach ($lembar['gabung'] as $rentang) {
            $gabung .= '<mergeCell ref="'.$rentang.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView workbookViewId="0">'.$pane.'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .($kolom !== '' ? '<cols>'.$kolom.'</cols>' : '')
            .'<sheetData>'.$lembar['xml'].'</sheetData>'
            .($gabung !== '' ? '<mergeCells count="'.count($lembar['gabung']).'">'.$gabung.'</mergeCells>' : '')
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }
}
