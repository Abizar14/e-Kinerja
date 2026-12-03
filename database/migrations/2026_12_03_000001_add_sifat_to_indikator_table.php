<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sifat data indikator rasio (PRD F0.4, R2):
 * - bulanan  : total periode = Σ pembilang ÷ Σ penyebut
 * - kumulatif: total periode = nilai bulan terakhir (mis. cakupan imunisasi)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->enum('sifat', ['bulanan', 'kumulatif'])->default('bulanan')->after('operator');
        });
    }

    public function down(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropColumn('sifat');
        });
    }
};
