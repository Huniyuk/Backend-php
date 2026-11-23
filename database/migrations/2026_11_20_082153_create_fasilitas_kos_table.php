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
        Schema::create('fasilitas_kos', function (Blueprint $table) {
            

            $table->foreignUuid('kost_id')->constrained('kosts','kost_id')->cascadeOnDelete();

            $table->foreignUuid('fasilitas_id')->constrained('fasilitas','fasilitas_id')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fasilitas_kos');
    }
};
