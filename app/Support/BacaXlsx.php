<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca file .xlsx sederhana, cukup untuk mengambil isi sel.
 *
 * Yang dibaca adalah nilai yang tersimpan di file (hasil hitung rumus
 * terakhir saat file disimpan di Excel), bukan rumusnya. Tidak perlu
 * paket tambahan: hanya ekstensi PHP zip dan simplexml yang sudah ada
 * di XAMPP maupun server Linux pada umumnya.
 */
class BacaXlsx
{
    private ZipArchive $zip;

    /** @var array<int, string> */
    private array $teksBersama = [];

    /** @var array<string, string> nama sheet => jalur berkas di dalam zip */
    private array $sheet = [];

    public function __construct(string $berkas)
    {
        if (! is_file($berkas)) {
            throw new RuntimeException('File tidak ditemukan: '.$berkas);
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif. Aktifkan extension=zip di php.ini.');
        }

        $this->zip = new ZipArchive;

        if ($this->zip->open($berkas) !== true) {
            throw new RuntimeException('File bukan Excel .xlsx yang sah: '.$berkas);
        }

        $this->bacaTeksBersama();
        $this->bacaDaftarSheet();
    }

    public function __destruct()
    {
        $this->zip->close();
    }

    /** @return string[] */
    public function namaSheet(): array
    {
        return array_keys($this->sheet);
    }

    /**
     * Isi satu sheet: [nomor baris => [nomor kolom => nilai]].
     * Nilai berupa string, float, atau bool. Sel kosong tidak dimuat.
     */
    public function isiSheet(string $nama): array
    {
        $jalur = $this->sheet[$nama] ?? throw new RuntimeException('Sheet tidak ada: '.$nama);
        $xml = $this->xml($jalur);
        $hasil = [];

        foreach ($xml->sheetData->row ?? [] as $baris) {
            foreach ($baris->c as $sel) {
                $alamat = (string) $sel['r'];

                if (! preg_match('/^([A-Z]+)(\d+)$/', $alamat, $m)) {
                    continue;
                }

                $nilai = $this->nilaiSel($sel);

                if ($nilai !== null) {
                    $hasil[(int) $m[2]][self::nomorKolom($m[1])] = $nilai;
                }
            }
        }

        return $hasil;
    }

    public static function nomorKolom(string $huruf): int
    {
        $nomor = 0;

        foreach (str_split($huruf) as $satu) {
            $nomor = $nomor * 26 + (ord($satu) - 64);
        }

        return $nomor;
    }

    private function nilaiSel(SimpleXMLElement $sel): string|float|bool|null
    {
        $jenis = (string) $sel['t'];

        if ($jenis === 'inlineStr') {
            return $this->gabungTeks($sel->is);
        }

        if (! isset($sel->v)) {
            return null;
        }

        $v = (string) $sel->v;

        return match ($jenis) {
            's' => $this->teksBersama[(int) $v] ?? null,
            'b' => $v === '1',
            'str' => $v,
            'e' => null, // #DIV/0!, #REF!, dan sejenisnya
            default => is_numeric($v) ? (float) $v : $v,
        };
    }

    private function bacaTeksBersama(): void
    {
        if ($this->zip->locateName('xl/sharedStrings.xml') === false) {
            return;
        }

        foreach ($this->xml('xl/sharedStrings.xml')->si as $si) {
            $this->teksBersama[] = $this->gabungTeks($si);
        }
    }

    /** Teks bisa polos (<t>) atau berformat (<r><t>..</t></r> berulang). */
    private function gabungTeks(?SimpleXMLElement $el): string
    {
        // Sel teks kosong (<c t="inlineStr"></c>) tidak punya isi sama sekali.
        if ($el === null || (! isset($el->t) && ! isset($el->r))) {
            return '';
        }

        if (isset($el->t)) {
            return (string) $el->t;
        }

        $teks = '';
        foreach ($el->r as $r) {
            $teks .= (string) $r->t;
        }

        return $teks;
    }

    private function bacaDaftarSheet(): void
    {
        $tujuan = [];

        foreach ($this->xml('xl/_rels/workbook.xml.rels')->Relationship as $rel) {
            $target = ltrim((string) $rel['Target'], '/');
            $tujuan[(string) $rel['Id']] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
        }

        foreach ($this->xml('xl/workbook.xml')->sheets->sheet as $sheet) {
            $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];

            if (isset($tujuan[$id])) {
                $this->sheet[(string) $sheet['name']] = $tujuan[$id];
            }
        }
    }

    private function xml(string $jalur): SimpleXMLElement
    {
        $isi = $this->zip->getFromName($jalur);

        if ($isi === false) {
            throw new RuntimeException('Bagian file Excel tidak ditemukan: '.$jalur);
        }

        return new SimpleXMLElement($isi, LIBXML_NONET | LIBXML_COMPACT);
    }
}
