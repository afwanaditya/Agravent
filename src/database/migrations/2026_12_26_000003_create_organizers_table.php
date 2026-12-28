<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizers', function (Blueprint $table) {
            $table->increments('id_penyelenggara');
            $table->unsignedInteger('id_user');
            $table->string('nama_organisasi', 150);
            $table->string('jenis_penyelenggara', 50);
            $table->string('nama_pic', 120);
            $table->string('kontak_pic', 30);
            $table->text('alamat')->nullable();
            $table->string('status_verifikasi', 30)->default('terverifikasi');

            $table->foreign('id_user')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizers');
    }
};
