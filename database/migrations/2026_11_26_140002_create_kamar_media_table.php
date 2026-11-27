<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kamar_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kamar_id')->constrained('kamar', 'kamar_id')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name')->nullable();
            $table->string('file_type', 100)->nullable();
            $table->enum('tipe_media', ['foto', 'video'])->default('foto');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('is_utama')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['kamar_id', 'is_utama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamar_media');
    }
};
