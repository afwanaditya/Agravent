<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_evaluations', function (Blueprint $table) {
            $table->increments('id_evaluasi');
            $table->unsignedInteger('id_event');
            $table->unsignedInteger('submitted_by');
            $table->unsignedInteger('validator_id')->nullable();

            // NULL = data belum tersedia, berbeda dengan nilai 0 (KF-17)
            $table->integer('pengunjung_domestik')->nullable();
            $table->integer('pengunjung_mancanegara')->nullable();
            $table->integer('total_pengunjung')->nullable();
            $table->decimal('rata_lama_tinggal_hari', 5, 2)->nullable();
            $table->decimal('rata_pengeluaran_rupiah', 14, 2)->nullable();
            $table->decimal('persen_persepsi_positif', 5, 2)->nullable();

            $table->string('sumber_data', 150);
            $table->string('periode_pengumpulan', 80);
            $table->integer('jumlah_responden')->nullable();
            $table->enum('status_validasi', ['draft', 'menunggu_validasi', 'revisi', 'tervalidasi'])->default('menunggu_validasi');
            $table->text('catatan_validasi')->nullable();
            $table->timestamp('validated_at')->nullable();

            $table->foreign('id_event')->references('id_event')->on('events')->restrictOnDelete();
            $table->foreign('submitted_by')->references('id_user')->on('users')->restrictOnDelete();
            $table->foreign('validator_id')->references('id_user')->on('users')->restrictOnDelete();

            $table->index(['status_validasi', 'id_event'], 'idx_eval_validated');
        });

        DB::statement('ALTER TABLE event_evaluations ADD CONSTRAINT chk_eval_nilai CHECK (
            (pengunjung_domestik IS NULL OR pengunjung_domestik >= 0)
            AND (pengunjung_mancanegara IS NULL OR pengunjung_mancanegara >= 0)
            AND (total_pengunjung IS NULL OR total_pengunjung >= 0)
            AND (rata_lama_tinggal_hari IS NULL OR rata_lama_tinggal_hari >= 0)
            AND (rata_pengeluaran_rupiah IS NULL OR rata_pengeluaran_rupiah >= 0)
            AND (persen_persepsi_positif IS NULL OR persen_persepsi_positif BETWEEN 0 AND 100)
            AND (jumlah_responden IS NULL OR jumlah_responden > 0)
        )');
    }

    public function down(): void
    {
        Schema::dropIfExists('event_evaluations');
    }
};
