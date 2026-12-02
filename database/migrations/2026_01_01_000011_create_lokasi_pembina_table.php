<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Petugas pembina sebuah lokasi, boleh lebih dari satu orang.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi_pembina', function (Blueprint $table) {
            $table->foreignId('lokasi_id')->constrained('lokasi')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->primary(['lokasi_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_pembina');
    }
};
