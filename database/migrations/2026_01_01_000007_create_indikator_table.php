<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Indikator kinerja (SPM, PKP, Mutu, INM) per tahun.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikator', function (Blueprint $table) {
            $table->id();

            // Data pokok
            $table->unsignedSmallInteger('tahun');
            $table->string('kode', 30);
            $table->string('nama');
            $table->text('definisi')->nullable();
            $table->foreignId('kelompok_id')->nullable()->constrained('kelompok')->nullOnDelete();
            $table->string('jenis_pelayanan')->nullable();

            // Cara pengisian capaian (dipakai penuh di Fase 1)
            $table->enum('tipe_input', ['rasio_bulanan', 'kumulatif_sasaran', 'skor'])
                ->default('rasio_bulanan');

            // Kolom hitung
            $table->string('satuan', 30)->nullable();
            $table->string('pembilang_ket')->nullable();
            $table->string('penyebut_ket')->nullable();
            $table->decimal('target', 10, 2)->nullable();
            $table->enum('operator', ['>=', '<='])->default('>=');
            $table->decimal('sasaran_riil', 12, 2)->nullable();
            $table->decimal('sasaran_dkk', 12, 2)->nullable();

            // Kolom khusus indikator mutu
            $table->boolean('profil')->default(false);
            $table->enum('tingkat_mutu', ['program', 'puskesmas'])->nullable();

            // Alur penetapan
            $table->enum('status', ['draf', 'diusulkan', 'ditetapkan'])->default('draf');
            $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditetapkan_pada')->nullable();
            $table->text('catatan_status')->nullable();

            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['tahun', 'kode']);
            $table->index(['tahun', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikator');
    }
};
