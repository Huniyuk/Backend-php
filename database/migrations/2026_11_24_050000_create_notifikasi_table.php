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
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kategori', 50)->index(); // tagihan_pembayaran, info_kamar, laporan_keluhan, promo_komunitas
            $table->string('tipe_badge', 50); // jatuh_tempo, dalam_pengerjaan, pengumuman_kos, etc.
            $table->string('label_badge', 100); // e.g. "JATUH TEMPO"
            $table->string('warna_badge', 30)->default('info');
            $table->string('judul');
            $table->text('pesan');
            $table->string('referensi_tipe', 50)->nullable(); // tagihan_sewa, laporan_kerusakan, dll
            $table->string('referensi_id')->nullable();
            $table->string('referensi_nomor', 100)->nullable(); // e.g. #TKT-402, TAG-202611-2849
            $table->string('pengirim_nama', 100)->nullable(); // e.g. "Pengelola Utama"
            $table->json('actions')->nullable(); // Action buttons / links
            $table->json('data_tambahan')->nullable(); // Additional meta
            $table->dateTime('dibaca_pada')->nullable()->index(); // Null = unread
            $table->timestamps();

            $table->index(['user_id', 'dibaca_pada']);
            $table->index(['user_id', 'kategori']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
