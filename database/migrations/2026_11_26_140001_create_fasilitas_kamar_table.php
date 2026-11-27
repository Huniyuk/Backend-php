<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fasilitas_kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('kamar_id')->constrained('kamar', 'kamar_id')->cascadeOnDelete();
            $table->foreignUuid('fasilitas_id')->constrained('fasilitas', 'fasilitas_id')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['kamar_id', 'fasilitas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fasilitas_kamar');
    }
};
