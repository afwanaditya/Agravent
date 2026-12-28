<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->increments('id_lokasi');
            $table->string('nama_lokasi', 150);
            $table->text('alamat');
            $table->string('kecamatan', 80);
            $table->integer('kapasitas')->nullable();
            $table->boolean('status_aktif')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
