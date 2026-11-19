<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number', 25)->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone_number');
            $table->string('security_otp', 6)->nullable()->after('password_reset_otp_expires_at');
            $table->timestamp('security_otp_expires_at')->nullable()->after('security_otp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone_number',
                'avatar',
                'security_otp',
                'security_otp_expires_at',
            ]);
        });
    }
};
