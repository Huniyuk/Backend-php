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
        Schema::create('transaksi_pembayaran', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tagihan_id')->constrained('tagihan_sewa')->cascadeOnDelete();
            $table->string('order_id', 100)->unique();
            $table->string('metode_pembayaran', 50);
            $table->string('tipe_pembayaran', 50);
            $table->string('nomor_va', 100)->nullable();
            $table->string('bank', 30)->nullable();
            $table->text('qr_code_url')->nullable();
            $table->text('deeplink_url')->nullable();
            $table->unsignedBigInteger('nominal');
            $table->string('status_transaksi', 30)->default('pending');
            $table->dateTime('waktu_kadaluarsa')->nullable();
            $table->dateTime('waktu_pembayaran')->nullable();
            $table->json('payload_gateway')->nullable();
            $table->timestamps();

            $table->index(['tagihan_id', 'status_transaksi']);
            $table->index('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi_pembayaran');
    }
};
