<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keterangan tiap tingkat skor (0/4/7/10) untuk indikator bertipe skor,
 * mis. variabel manajemen PKP Klaster 1. Disimpan sebagai JSON
 * {"0": "Tidak ada", "4": "...", "7": "...", "10": "..."}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->text('skor_skala')->nullable()->after('pkp_urutan');
        });
    }

    public function down(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropColumn('skor_skala');
        });
    }
};
