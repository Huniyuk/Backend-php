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
        Schema::create('kategori_kost', function (Blueprint $table) {


            $table->foreignUuid('kategori_id')->constrained('kategori','kategori_id')->cascadeOnDelete();

            $table->foreignUuid('kost_id')->constrained('kosts','kost_id')->cascadeOnDelete();

            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kategori_kost');
    }
};
