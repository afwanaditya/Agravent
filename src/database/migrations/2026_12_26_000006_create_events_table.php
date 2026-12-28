<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->increments('id_event');
            $table->unsignedInteger('id_penyelenggara');
            $table->unsignedInteger('id_kategori');
            $table->unsignedInteger('id_lokasi');
            $table->unsignedInteger('created_by');
            $table->string('nama_event', 200);
            $table->text('deskripsi');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('penanggung_jawab', 120);
            $table->enum('status_event', ['draft', 'revisi', 'terpublikasi', 'dibatalkan', 'diarsipkan'])->default('draft');
            $table->text('catatan_kelengkapan')->nullable();
            $table->text('alasan_perubahan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->foreign('id_penyelenggara')->references('id_penyelenggara')->on('organizers')->restrictOnDelete();
            $table->foreign('id_kategori')->references('id_kategori')->on('event_categories')->restrictOnDelete();
            $table->foreign('id_lokasi')->references('id_lokasi')->on('locations')->restrictOnDelete();
            $table->foreign('created_by')->references('id_user')->on('users')->restrictOnDelete();

            $table->index(['status_event', 'tanggal_mulai', 'id_kategori', 'id_lokasi'], 'idx_events_public_filter');
            $table->index(['id_lokasi', 'tanggal_mulai', 'tanggal_selesai', 'status_event'], 'idx_events_conflict');
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_tanggal CHECK (tanggal_selesai >= tanggal_mulai)');
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
