<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Angka capaian tiap indikator per bulan.
 *
 * Satu baris = satu indikator pada satu bulan. Isinya angka mentah
 * (pembilang dan penyebut), bukan data pasien perorangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indikator_id')->constrained('indikator')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');

            // Angka mentah. Indikator rasio memakai keduanya, indikator
            // kumulatif hanya memakai pembilang, indikator skor memakai nilai.
            $table->decimal('pembilang', 14, 2)->nullable();
            $table->decimal('penyebut', 14, 2)->nullable();

            // Hasil hitung yang disimpan supaya rekap tidak perlu menghitung ulang.
            $table->decimal('nilai', 8, 2)->nullable();

            $table->text('analisa')->nullable();
            $table->text('rtl')->nullable();

            $table->enum('status', ['draf', 'terkirim', 'terverifikasi'])->default('draf');
            $table->boolean('terkunci')->default(false);

            $table->foreignId('diisi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diisi_pada')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->string('catatan_verifikasi')->nullable();

            $table->timestamps();

            $table->unique(['indikator_id', 'bulan']);
            $table->index(['bulan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capaian');
    }
};
