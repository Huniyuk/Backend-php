<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan_sewa', function (Blueprint $table) {
            $table->foreignUuid('kamar_id')
                ->nullable()
                ->after('kost_id')
                ->constrained('kamar', 'kamar_id')
                ->nullOnDelete();
        });

        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->foreignUuid('kamar_id')
                ->nullable()
                ->after('kost_id')
                ->constrained('kamar', 'kamar_id')
                ->nullOnDelete();
        });

        Schema::table('kost_users', function (Blueprint $table) {
            $table->foreignUuid('kamar_id')
                ->nullable()
                ->after('kost_id')
                ->constrained('kamar', 'kamar_id')
                ->nullOnDelete();
            $table->foreignUuid('tagihan_id')
                ->nullable()
                ->after('kamar_id')
                ->constrained('tagihan_sewa', 'id')
                ->nullOnDelete();
            $table->unsignedInteger('jumlah_penghuni')->nullable()->default(1)->after('durasi_bulan');
            $table->json('nama_penghuni')->nullable()->after('jumlah_penghuni');
        });
    }

    public function down(): void
    {
        Schema::table('kost_users', function (Blueprint $table) {
            if (Schema::hasColumn('kost_users', 'tagihan_id')) {
                $table->dropConstrainedForeignId('tagihan_id');
            }
            if (Schema::hasColumn('kost_users', 'kamar_id')) {
                $table->dropConstrainedForeignId('kamar_id');
            }
            if (Schema::hasColumn('kost_users', 'jumlah_penghuni')) {
                $table->dropColumn('jumlah_penghuni');
            }
            if (Schema::hasColumn('kost_users', 'nama_penghuni')) {
                $table->dropColumn('nama_penghuni');
            }
        });

        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            if (Schema::hasColumn('laporan_kerusakan', 'kamar_id')) {
                $table->dropConstrainedForeignId('kamar_id');
            }
        });

        Schema::table('tagihan_sewa', function (Blueprint $table) {
            if (Schema::hasColumn('tagihan_sewa', 'kamar_id')) {
                $table->dropConstrainedForeignId('kamar_id');
            }
        });
    }
};
