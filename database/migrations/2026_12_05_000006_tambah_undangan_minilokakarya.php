<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data tambahan untuk draf undangan (nota dinas) minilokakarya:
 * jam rapat, nomor surat, dan tanggal surat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('minilokakarya', function (Blueprint $table) {
            $table->string('jam_mulai', 20)->nullable()->after('tanggal_rapat');
            $table->string('jam_selesai', 20)->nullable()->after('jam_mulai');
            $table->string('nomor_surat', 100)->nullable()->after('tempat');
            $table->date('tanggal_surat')->nullable()->after('nomor_surat');
        });
    }

    public function down(): void
    {
        Schema::table('minilokakarya', function (Blueprint $table) {
            $table->dropColumn(['jam_mulai', 'jam_selesai', 'nomor_surat', 'tanggal_surat']);
        });
    }
};
