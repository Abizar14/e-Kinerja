<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indikator rasio yang jawabannya hanya "terlaksana atau tidak".
 * PJ memilih Ya/Tidak; disimpan sebagai pembilang 1 atau 0, penyebut 1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->boolean('ya_tidak')->default(false)->after('boleh_lebih_100');
        });
    }

    public function down(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropColumn('ya_tidak');
        });
    }
};
