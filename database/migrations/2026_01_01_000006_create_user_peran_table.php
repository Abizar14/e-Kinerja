<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Satu akun boleh punya banyak peran.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_peran', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('peran_kode', 20);
            $table->primary(['user_id', 'peran_kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_peran');
    }
};
