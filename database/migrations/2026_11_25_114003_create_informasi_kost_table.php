<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('informasi_kost', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('informasi_id')->constrained('informasi','informasi_id')->cascadeOnDelete();
            $table->foreignUuid('kost_id')->constrained('kosts','kost_id')->cascadeOnDelete();
            $table->text('informasi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('informasi_kost');
    }
};
