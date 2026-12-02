<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Akun untuk masuk aplikasi. Login memakai username, bukan email.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->nullable()->unique()->constrained('pegawai')->nullOnDelete();
            $table->string('username', 60)->unique();
            $table->string('password');
            $table->boolean('harus_ganti_sandi')->default(true);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('gagal_login')->default(0);
            $table->timestamp('kunci_sampai')->nullable();
            $table->timestamp('login_terakhir')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
