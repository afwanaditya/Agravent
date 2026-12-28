<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permit_documents', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_izin');
            $table->string('jenis_dokumen', 80);
            $table->string('nama_file', 200);
            $table->string('path_file', 255);
            $table->string('mime_type', 60);
            $table->bigInteger('ukuran_byte');
            $table->integer('versi_unggah')->default(1);
            $table->enum('status_dokumen', ['menunggu', 'valid', 'perlu_revisi'])->default('menunggu');
            $table->text('catatan_revisi')->nullable();
            $table->timestamp('uploaded_at')->useCurrent();

            $table->foreign('id_izin')->references('id_izin')->on('permit_applications')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_documents');
    }
};
