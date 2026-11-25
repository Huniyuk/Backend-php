<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->unsignedBigInteger('biaya_listrik_air')->default(0)->after('harga');
            $table->unsignedBigInteger('biaya_kebersihan_keamanan')->default(0)->after('biaya_listrik_air');
            $table->unsignedTinyInteger('diskon_persen')->default(0)->after('biaya_kebersihan_keamanan');
            $table->unsignedBigInteger('diskon_nominal')->default(0)->after('diskon_persen');
            $table->unsignedTinyInteger('kapasitas_per_kamar')->default(1)->after('diskon_nominal');
        });
    }

    public function down(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->dropColumn([
                'biaya_listrik_air',
                'biaya_kebersihan_keamanan',
                'diskon_persen',
                'diskon_nominal',
                'kapasitas_per_kamar',
            ]);
        });
    }
};
