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
        Schema::create('laporan_kerusakan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nomor_tiket', 30)->unique();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('kost_id')->constrained('kosts', 'kost_id')->cascadeOnDelete();
            $table->string('kamar_nomor', 100)->nullable();
            $table->string('kategori', 50);
            $table->string('judul', 255);
            $table->text('deskripsi');
            $table->string('status', 30)->default('menunggu');
            $table->string('prioritas', 30)->default('sedang');
            $table->string('kontak_pelapor', 30)->nullable();
            $table->string('nama_teknisi', 100)->nullable();
            $table->text('catatan_penanganan')->nullable();
            $table->dateTime('jadwal_perbaikan')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_kerusakan');
    }
};
