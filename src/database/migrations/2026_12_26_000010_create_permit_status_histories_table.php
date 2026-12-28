<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permit_status_histories', function (Blueprint $table) {
            $table->increments('id_riwayat');
            $table->unsignedInteger('id_izin');
            $table->unsignedInteger('changed_by');
            $table->string('status_sebelum', 40)->nullable();
            $table->string('status_sesudah', 40);
            $table->text('catatan')->nullable();
            $table->timestamp('changed_at')->useCurrent();

            $table->foreign('id_izin')->references('id_izin')->on('permit_applications')->restrictOnDelete();
            $table->foreign('changed_by')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_status_histories');
    }
};
