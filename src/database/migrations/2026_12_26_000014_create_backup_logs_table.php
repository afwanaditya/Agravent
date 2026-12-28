<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_logs', function (Blueprint $table) {
            $table->increments('id_backup');
            $table->unsignedInteger('executed_by');
            $table->enum('jenis_operasi', ['backup', 'restore']);
            $table->enum('tipe_backup', ['otomatis', 'manual']);
            $table->string('lokasi_penyimpanan', 255);
            $table->bigInteger('ukuran_byte')->nullable();
            $table->enum('status_operasi', ['berhasil', 'gagal']);
            $table->text('catatan')->nullable();
            $table->timestamp('executed_at')->useCurrent();

            $table->foreign('executed_by')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
    }
};
