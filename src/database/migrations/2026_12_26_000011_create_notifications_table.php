<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->increments('id_notifikasi');
            $table->unsignedInteger('id_user');
            $table->unsignedInteger('id_izin')->nullable();
            $table->unsignedInteger('id_event')->nullable();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->boolean('sudah_dibaca')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_izin')->references('id_izin')->on('permit_applications')->nullOnDelete();
            $table->foreign('id_event')->references('id_event')->on('events')->nullOnDelete();

            $table->index(['id_user', 'sudah_dibaca', 'created_at'], 'idx_notif_user_unread');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
