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
        Schema::create('ulasan', function (Blueprint $table) {
            $table->uuid('ulasan_id')->primary();

            $table->foreignUuid('kost_users_id')->constrained('users','id')->cascadeOnDelete();
            $table->foreignUuid('kost_id')->constrained('kost_id','kosts')->cascadeOnDelete();
            $table->bigInteger('rating')->nullable();
            $table->string('komentar')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
