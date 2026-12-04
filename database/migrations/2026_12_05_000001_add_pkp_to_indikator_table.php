<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data Penilaian Kinerja Puskesmas (PKP) per indikator.
 *
 * - pkp_jalur      : letak indikator di lembar PKP, mis. ["K3", "Pelayanan
 *                    Penyakit Tidak Menular", "Hipertensi (SPM 8)"]. Unsur
 *                    pertama adalah kode klaster/kelompok.
 * - pkp_hitung     : cara menghitung capaian setahun, mengikuti rumus Excel:
 *                    "jumlah" (SUM bulan), "rata12" (SUM bulan / 12),
 *                    "terakhir" (angka bulan terakhir), "persen" (rata-rata persen).
 * - pkp_sasaran    : sasaran PKP bila berbeda dari sasaran riil indikator
 *                    (dipakai untuk indikator SPM yang juga dinilai di PKP).
 * - pkp_target     : target PKP dalam persen bila berbeda dari target indikator.
 * - pkp_target_abs : target sasaran (T) yang ditulis langsung di Excel bila
 *                    tidak sama dengan sasaran x target %.
 * - pkp_urutan     : urutan baris di Excel PKP, untuk menyusun rekap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->text('pkp_jalur')->nullable()->after('tingkat_mutu');
            $table->string('pkp_hitung', 12)->nullable()->after('pkp_jalur');
            $table->decimal('pkp_sasaran', 14, 2)->nullable()->after('pkp_hitung');
            $table->decimal('pkp_target', 10, 2)->nullable()->after('pkp_sasaran');
            $table->decimal('pkp_target_abs', 14, 2)->nullable()->after('pkp_target');
            $table->unsignedInteger('pkp_urutan')->nullable()->after('pkp_target_abs');
        });
    }

    public function down(): void
    {
        Schema::table('indikator', function (Blueprint $table) {
            $table->dropColumn(['pkp_jalur', 'pkp_hitung', 'pkp_sasaran', 'pkp_target', 'pkp_target_abs', 'pkp_urutan']);
        });
    }
};
