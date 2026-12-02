<?php

namespace Tests\Unit;

use App\Support\Angka;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Tes pembacaan dan penulisan angka gaya Indonesia. */
class AngkaTest extends TestCase
{
    #[DataProvider('contohAngka')]
    public function test_membaca_angka_gaya_indonesia(mixed $masukan, ?float $harapan): void
    {
        $this->assertSame($harapan, Angka::parse($masukan));
    }

    public static function contohAngka(): array
    {
        return [
            'koma sebagai desimal' => ['85,5', 85.5],
            'titik ribuan dan koma desimal' => ['1.234,5', 1234.5],
            'satu titik dengan 3 angka adalah ribuan' => ['20.195', 20195.0],
            'satu titik dengan 1 angka adalah desimal' => ['85.5', 85.5],
            'sasaran dengan titik ribuan' => ['19.800', 19800.0],
            'dua titik ribuan' => ['1.234.567', 1234567.0],
            'gaya Inggris lengkap' => ['1,234.5', 1234.5],
            'dua koma ribuan' => ['1,234,567', 1234567.0],
            'angka bulat biasa' => ['100', 100.0],
            'angka negatif' => ['-12,5', -12.5],
            'ada tanda persen' => ['85,5%', 85.5],
            'ada spasi' => ['  1.000  ', 1000.0],
            'sudah berupa integer' => [42, 42.0],
            'sudah berupa float' => [4.25, 4.25],
            'kosong' => ['', null],
            'null' => [null, null],
            'bukan angka' => ['tidak ada', null],
        ];
    }

    #[DataProvider('contohFormat')]
    public function test_menulis_angka_gaya_indonesia(mixed $masukan, ?int $desimal, string $harapan): void
    {
        $this->assertSame($harapan, Angka::format($masukan, $desimal));
    }

    public static function contohFormat(): array
    {
        return [
            'ribuan memakai titik' => [20195, 0, '20.195'],
            'desimal memakai koma' => [85.5, 1, '85,5'],
            'otomatis tanpa desimal' => [100.0, null, '100'],
            'otomatis satu desimal' => [85.5, null, '85,5'],
            'otomatis dua desimal' => [85.25, null, '85,25'],
            'ribuan dan desimal' => [1234.5, 1, '1.234,5'],
            'kosong menjadi tanda hubung' => [null, null, '-'],
        ];
    }

    public function test_persen_menambahkan_tanda_persen(): void
    {
        $this->assertSame('85,5%', Angka::persen('85,5'));
        $this->assertSame('-', Angka::persen(null));
    }
}
