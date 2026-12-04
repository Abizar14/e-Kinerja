<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan rapat minilokakarya bulanan: waktu, tempat, agenda, notulen,
 * program baru, dan kesepakatan. Angka capaian tidak disimpan di sini;
 * angka selalu diambil langsung dari data capaian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minilokakarya', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->date('tanggal_rapat')->nullable();
            $table->string('tempat', 150)->nullable();
            $table->text('agenda')->nullable();
            $table->text('notulen')->nullable();
            $table->text('program_baru')->nullable();
            $table->text('kesepakatan')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minilokakarya');
    }
};
