<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kost_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kost_id')->constrained('kosts', 'kost_id')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_type')->nullable();
            $table->string('tipe_media', 20)->default('foto');
            $table->bigInteger('file_size')->default(0);
            $table->boolean('is_utama')->default(false);
            $table->integer('urutan')->default(0);
            $table->timestamps();

            $table->index(['kost_id', 'is_utama']);
            $table->index(['kost_id', 'tipe_media']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kost_media');
    }
};
