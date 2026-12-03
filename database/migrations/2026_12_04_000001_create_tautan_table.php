<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan web pelaporan yang wajib diisi puskesmas (aplikasi pusat, provinsi,
 * kota), dikelompokkan per klaster dan ditampilkan di Beranda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tautan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelompok_id')->nullable()->constrained('kelompok')->nullOnDelete();
            $table->string('bagian', 100)->nullable();     // mis. "Kesehatan lingkungan", "Survei"
            $table->string('nama', 150);
            $table->string('url', 500);
            $table->string('keterangan', 255)->nullable();
            $table->string('tingkat', 20)->nullable();      // pusat, provinsi, kabkota, puskesmas
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'kelompok_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tautan');
    }
};
