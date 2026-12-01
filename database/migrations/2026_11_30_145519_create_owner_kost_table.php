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
        Schema::create('owner_kost', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignUuid('kost_id')->constrained('kosts', 'kost_id')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('owner_kost');
    }
};
