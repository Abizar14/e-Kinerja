<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nama dari data lama yang belum dikenali sebagai pegawai mana pun.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nama_belum_cocok', function (Blueprint $table) {
            $table->id();
            $table->string('alias');
            $table->string('keterangan')->nullable();
            $table->string('sumber')->nullable();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->boolean('selesai')->default(false);
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diselesaikan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nama_belum_cocok');
    }
};
