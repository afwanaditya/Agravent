<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_promotions', function (Blueprint $table) {
            $table->increments('id_promosi');
            $table->unsignedInteger('id_event')->unique();
            $table->unsignedInteger('updated_by');
            $table->string('judul_promosi', 200);
            $table->text('deskripsi_publik');
            $table->string('poster_path', 255)->nullable();
            $table->text('info_pelaksanaan');
            $table->enum('status_publikasi', ['draf', 'tayang', 'nonaktif'])->default('draf');
            $table->timestamp('tanggal_publikasi')->nullable();

            $table->foreign('id_event')->references('id_event')->on('events')->cascadeOnDelete();
            $table->foreign('updated_by')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_promotions');
    }
};
