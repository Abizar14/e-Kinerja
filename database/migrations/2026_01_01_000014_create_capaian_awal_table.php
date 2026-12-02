<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tempat menampung angka bulanan SPM dari data lama (file Excel).
// Belum dipakai di Fase 0; nanti dipindahkan ke tabel "capaian" pada Fase 1.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capaian_awal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indikator_id')->constrained('indikator')->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan');
            $table->decimal('nilai', 12, 2)->nullable();
            $table->string('sumber')->nullable();
            $table->timestamps();

            $table->unique(['indikator_id', 'bulan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capaian_awal');
    }
};
