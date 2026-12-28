<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_guides', function (Blueprint $table) {
            $table->increments('id_panduan');
            $table->unsignedInteger('id_role')->nullable(); // NULL = panduan publik
            $table->unsignedInteger('updated_by');
            $table->string('judul_panduan', 150);
            $table->string('konten_file', 255);
            $table->string('versi', 20);
            $table->timestamp('updated_at')->useCurrent();

            $table->foreign('id_role')->references('id_role')->on('roles')->nullOnDelete();
            $table->foreign('updated_by')->references('id_user')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_guides');
    }
};
