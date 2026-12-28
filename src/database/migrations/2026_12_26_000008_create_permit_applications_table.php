<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permit_applications', function (Blueprint $table) {
            $table->increments('id_izin');
            $table->unsignedInteger('id_event');
            $table->unsignedInteger('submitted_by');
            $table->string('nomor_pengajuan', 40)->unique();
            $table->timestamp('tanggal_pengajuan')->useCurrent();
            $table->enum('status_izin', ['diajukan', 'verifikasi', 'perlu_revisi', 'menunggu_keputusan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->unsignedInteger('verifikator_id')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->unsignedInteger('pengambil_keputusan_id')->nullable();
            $table->text('alasan_keputusan')->nullable();
            $table->timestamp('tanggal_keputusan')->nullable();
            $table->integer('versi_pengajuan')->default(1);

            $table->foreign('id_event')->references('id_event')->on('events')->restrictOnDelete();
            $table->foreign('submitted_by')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('verifikator_id')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('pengambil_keputusan_id')->references('id_user')->on('users')->restrictOnDelete();

            $table->index(['status_izin', 'id_event', 'tanggal_pengajuan'], 'idx_permit_status_event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_applications');
    }
};
