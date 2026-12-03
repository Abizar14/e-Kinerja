<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyebut yang sudah ditentukan Tim Mutu (angka sama setiap bulan, mis.
 * jumlah pegawai). Bila diisi, PJ cukup mengisi pembilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->decimal('penyebut_tetap', 12, 2)->nullable()->after('penyebut_ket');
        });
    }

    public function down(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropColumn('penyebut_tetap');
        });
    }
};
