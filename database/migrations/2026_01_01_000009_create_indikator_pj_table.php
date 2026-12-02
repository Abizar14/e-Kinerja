<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Penanggung jawab indikator, boleh lebih dari satu orang.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikator_pj', function (Blueprint $table) {
            $table->foreignId('indikator_id')->constrained('indikator')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->primary(['indikator_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikator_pj');
    }
};
