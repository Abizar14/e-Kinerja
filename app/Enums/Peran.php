<?php

namespace App\Enums;

/**
 * Daftar peran (role) yang ada di aplikasi.
 * Satu akun boleh memiliki beberapa peran sekaligus.
 */
enum Peran: string
{
    case Admin = 'admin';
    case Kapus = 'kapus';
    case TimMutu = 'tim_mutu';
    case PjKlaster = 'pj_klaster';
    case PjProgram = 'pj_program';
    case PjKeuangan = 'pj_keuangan';
    case Petugas = 'petugas';
    case Dinkes = 'dinkes';

    /** Nama peran untuk ditampilkan di layar. */
    public function nama(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Kapus => 'Kepala Puskesmas',
            self::TimMutu => 'Tim Mutu',
            self::PjKlaster => 'PJ Klaster',
            self::PjProgram => 'PJ Program',
            self::PjKeuangan => 'PJ Keuangan',
            self::Petugas => 'Petugas',
            self::Dinkes => 'Dinkes',
        };
    }

    /** Penjelasan singkat hak tiap peran. */
    public function keterangan(): string
    {
        return match ($this) {
            self::Admin => 'Semua data master, akun, pengaturan, dan log.',
            self::Kapus => 'Melihat semua data dan satu-satunya peran yang dapat menetapkan indikator.',
            self::TimMutu => 'Mengubah indikator, memverifikasi dan membuka kunci capaian, mengisi bulan yang lewat batas.',
            self::PjKlaster => 'Melihat data dan mengubah sasaran.',
            self::PjProgram => 'Mengisi capaian bulanan indikator miliknya sebelum batas tanggal.',
            self::PjKeuangan => 'Melihat data; mengelola BOK pada Fase 3.',
            self::Petugas => 'Melihat data master.',
            self::Dinkes => 'Hanya melihat capaian dan rekap.',
        };
    }

    /** Semua kode peran sebagai array string. */
    public static function semuaKode(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }

    /** Nama peran dari sebuah kode; kembalikan kodenya bila tidak dikenal. */
    public static function namaDari(string $kode): string
    {
        return self::tryFrom($kode)?->nama() ?? $kode;
    }
}
