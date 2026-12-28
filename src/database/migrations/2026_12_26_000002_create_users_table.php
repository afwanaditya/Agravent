<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id_user');
            $table->unsignedInteger('id_role');
            $table->string('nama_lengkap', 120);
            $table->string('email', 120)->unique();
            $table->string('password_hash', 255);
            $table->string('no_telepon', 25)->nullable();
            $table->string('instansi', 120)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamp('terakhir_login')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->foreign('id_role')->references('id_role')->on('roles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
