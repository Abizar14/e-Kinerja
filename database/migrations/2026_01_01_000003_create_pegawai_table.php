<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daftar pegawai puskesmas. Tidak menyimpan data pasien.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nip', 30)->nullable()->unique();
            $table->string('profesi')->nullable();
            $table->string('jabatan')->nullable();
            $table->foreignId('kelompok_id')->nullable()->constrained('kelompok')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
