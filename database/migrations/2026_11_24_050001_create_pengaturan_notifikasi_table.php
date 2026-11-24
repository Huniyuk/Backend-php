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
        Schema::create('pengaturan_notifikasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUlid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('notif_tagihan')->default(true);
            $table->boolean('notif_laporan')->default(true);
            $table->boolean('notif_info_kamar')->default(true);
            $table->boolean('notif_promo')->default(true);
            $table->boolean('email_notif')->default(true);
            $table->boolean('whatsapp_notif')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_notifikasi');
    }
};
