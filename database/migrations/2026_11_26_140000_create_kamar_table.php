<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kamar', function (Blueprint $table) {
            $table->uuid('kamar_id')->primary();
            $table->foreignUuid('kost_id')->constrained('kosts', 'kost_id')->cascadeOnDelete();
            $table->string('nama_kamar', 120);
            $table->string('nomor_kamar', 50)->nullable();
            $table->string('tipe_kamar', 60)->default('standard');
            $table->string('lantai', 30)->nullable();
            $table->string('ukuran_kamar', 50)->nullable();
            $table->unsignedBigInteger('harga_sewa_per_bulan')->default(0);
            $table->unsignedBigInteger('biaya_listrik_air')->default(0);
            $table->unsignedBigInteger('biaya_kebersihan_keamanan')->default(0);
            $table->unsignedTinyInteger('diskon_persen')->default(0);
            $table->unsignedBigInteger('diskon_nominal')->default(0);
            $table->unsignedInteger('kapasitas_maks')->default(1);
            $table->unsignedInteger('jumlah_unit')->default(1);
            $table->unsignedInteger('sisa_unit')->default(1);
            $table->enum('status_kamar', ['tersedia', 'terisi', 'maintenance'])->default('tersedia');
            $table->text('deskripsi_kamar')->nullable();
            $table->timestamps();

            $table->index(['kost_id', 'status_kamar']);
            $table->index('tipe_kamar');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamar');
    }
};
