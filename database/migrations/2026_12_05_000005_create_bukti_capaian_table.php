<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Berkas bukti capaian (PDF, foto, dokumen) per indikator per bulan.
 * Dikaitkan ke indikator dan bulan, bukan ke baris capaian, supaya bukti
 * tidak ikut terhapus saat angka bulan itu dikosongkan lalu diisi ulang.
 * Berkasnya disimpan di storage/app/private/bukti, tidak bisa dibuka
 * langsung dari web.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_capaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indikator_id')->constrained('indikator')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->string('nama_asli', 200);
            $table->string('jalur', 255);
            $table->unsignedInteger('ukuran');
            $table->string('mime', 120)->nullable();
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['indikator_id', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_capaian');
    }
};
