<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan_sewa', function (Blueprint $table) {
            $table->unsignedBigInteger('platform_fee')->default(0)->after('total_tagihan');
            $table->unsignedBigInteger('owner_net_amount')->nullable()->after('platform_fee');
        });

        Schema::create('owner_wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUlid('owner_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('balance')->default(0);
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_mutations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('wallet_id')->constrained('owner_wallets')->cascadeOnDelete();
            $table->foreignUuid('tagihan_id')->nullable()->constrained('tagihan_sewa')->nullOnDelete();
            $table->foreignUuid('kost_id')->nullable()->constrained('kosts', 'kost_id')->nullOnDelete();
            $table->enum('type', ['credit', 'debit']);
            $table->string('category', 40)->default('sewa_kamar');
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->unsignedBigInteger('fee_amount')->default(0);
            $table->unsignedBigInteger('net_amount')->default(0);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'type', 'created_at']);
            $table->index(['wallet_id', 'kost_id']);
            $table->unique(['tagihan_id', 'type'], 'wallet_mutations_tagihan_type_unique');
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUlid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('wallet_id')->constrained('owner_wallets')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('transfer_fee')->default(0);
            $table->enum('status', ['pending', 'approved', 'completed', 'rejected'])->default('pending');
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_holder', 120)->nullable();
            $table->string('proof_url', 255)->nullable();
            $table->text('admin_note')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_requests');
        Schema::dropIfExists('wallet_mutations');
        Schema::dropIfExists('owner_wallets');

        Schema::table('tagihan_sewa', function (Blueprint $table) {
            $table->dropColumn(['platform_fee', 'owner_net_amount']);
        });
    }
};
