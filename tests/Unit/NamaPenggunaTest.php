<?php

namespace Tests\Unit;

use App\Support\NamaPengguna;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Tes pembuatan username dari nama pegawai. */
class NamaPenggunaTest extends TestCase
{
    #[DataProvider('contohNama')]
    public function test_username_dari_nama(string $nama, string $harapan): void
    {
        $this->assertSame($harapan, NamaPengguna::dari($nama));
    }

    public static function contohNama(): array
    {
        return [
            'dua kata biasa' => ['Anisha Sagita', 'anisha.sagita'],
            'gelar setelah koma dibuang' => ['Anisha Sagita, S.Kep', 'anisha.sagita'],
            'gelar di depan dibuang' => ['dr. Hendra Wijaya', 'hendra.wijaya'],
            'tiga kata diambil dua' => ['Ni Ketut Asri Hartini', 'ni.ketut'],
            'keterangan dalam kurung dibuang' => ['Setiana (Kutilang)', 'setiana'],
            'satu kata saja' => ['Setiana', 'setiana'],
            'huruf besar semua' => ['NADIA ROSSELINI', 'nadia.rosselini'],
            'gelar panjang di belakang' => ['Budi Santoso, A.Md.Kep', 'budi.santoso'],
        ];
    }
}
