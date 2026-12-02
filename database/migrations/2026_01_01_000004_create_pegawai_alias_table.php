<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Semua cara nama pegawai dituliskan di data lama, mis. "Setiana (Kutilang)".
// alias_norm = huruf kecil dan tanpa spasi berlebih, dipakai agar satu alias
// hanya boleh dimiliki satu pegawai.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai_alias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->string('alias');
            $table->string('alias_norm')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai_alias');
    }
};
