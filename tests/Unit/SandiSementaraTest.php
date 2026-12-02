<?php

namespace Tests\Unit;

use App\Support\SandiSementara;
use PHPUnit\Framework\TestCase;

/** Tes bentuk kata sandi sementara. */
class SandiSementaraTest extends TestCase
{
    public function test_bentuknya_empat_huruf_tanda_hubung_empat_angka(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertMatchesRegularExpression('/^[a-z]{4}-[0-9]{4}$/', SandiSementara::buat());
        }
    }

    public function test_tidak_memakai_huruf_dan_angka_yang_mirip(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $sandi = SandiSementara::buat().SandiSementara::panjang(12);

            $this->assertDoesNotMatchRegularExpression('/[bgiloqsz01]/', $sandi);
        }
    }

    public function test_sandi_panjang_dua_belas_karakter(): void
    {
        $this->assertSame(12, strlen(SandiSementara::panjang(12)));
    }
}
