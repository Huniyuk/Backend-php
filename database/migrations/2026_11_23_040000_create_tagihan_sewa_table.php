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
        Schema::create('tagihan_sewa', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nomor_tagihan', 50)->unique();
            $table->string('nomor_invoice', 50)->nullable()->unique();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('kost_id')->constrained('kosts', 'kost_id')->cascadeOnDelete();
            $table->string('kamar_nomor', 100);
            $table->date('periode_sewa_mulai');
            $table->date('periode_sewa_selesai');
            $table->dateTime('jatuh_tempo');
            $table->unsignedBigInteger('biaya_sewa');
            $table->unsignedBigInteger('biaya_listrik_air')->default(0);
            $table->unsignedBigInteger('biaya_kebersihan_keamanan')->default(0);
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('total_tagihan');
            $table->string('status', 30)->default('menunggu_pembayaran');
            $table->dateTime('tanggal_bayar')->nullable();
            $table->boolean('auto_debit')->default(false);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
            $table->index('jatuh_tempo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_sewa');
    }
};
