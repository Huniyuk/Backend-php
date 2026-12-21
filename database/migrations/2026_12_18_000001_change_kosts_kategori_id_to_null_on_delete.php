<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menghapus kategori tidak boleh ikut menghapus kost di dalamnya.
     */
    public function up(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->dropForeign(['kategori_id']);
        });

        Schema::table('kosts', function (Blueprint $table) {
            $table->foreign('kategori_id')
                ->references('kategori_id')
                ->on('kategori')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->dropForeign(['kategori_id']);
        });

        Schema::table('kosts', function (Blueprint $table) {
            $table->foreign('kategori_id')
                ->references('kategori_id')
                ->on('kategori')
                ->cascadeOnDelete();
        });
    }
};
