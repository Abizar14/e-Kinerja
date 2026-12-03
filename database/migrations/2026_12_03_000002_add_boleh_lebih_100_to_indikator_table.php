<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRD F1.1: pembilang tidak boleh melebihi penyebut, kecuali indikator yang
 * ditandai boleh di atas 100% (mis. kunjungan melebihi sasaran).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->boolean('boleh_lebih_100')->default(false)->after('sifat');
        });
    }

    public function down(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropColumn('boleh_lebih_100');
        });
    }
};
