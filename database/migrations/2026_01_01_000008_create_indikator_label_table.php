<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Satu indikator bisa dipakai beberapa laporan sekaligus (mis. SPM dan PKP).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikator_label', function (Blueprint $table) {
            $table->foreignId('indikator_id')->constrained('indikator')->cascadeOnDelete();
            $table->enum('label', ['SPM', 'PKP', 'MUTU', 'INM']);
            $table->primary(['indikator_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikator_label');
    }
};
