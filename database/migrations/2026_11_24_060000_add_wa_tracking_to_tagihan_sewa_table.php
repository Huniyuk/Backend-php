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
        Schema::table('tagihan_sewa', function (Blueprint $table) {
            $table->dateTime('wa_terkirim_pada')->nullable()->after('catatan');
            $table->unsignedInteger('wa_terkirim_count')->default(0)->after('wa_terkirim_pada');
            $table->string('wa_terakhir_status', 50)->nullable()->after('wa_terkirim_count');

            $table->index('wa_terkirim_pada');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tagihan_sewa', function (Blueprint $table) {
            $table->dropIndex(['wa_terkirim_pada']);
            $table->dropColumn(['wa_terkirim_pada', 'wa_terkirim_count', 'wa_terakhir_status']);
        });
    }
};
