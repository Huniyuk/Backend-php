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
        Schema::create('kost_users', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained('users','id')->cascadeOnDelete();
            $table->foreignUuid('kost_id')->constrained('kosts','kost_id')->cascadeOnDelete();
            $table->date('tanggal_masuk')->nullable();
            $table->bigInteger('durasi_bulan')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->bigInteger('total_harga')->nullable();
            $table->string('alasan_penolakan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kost_users');
    }
};
