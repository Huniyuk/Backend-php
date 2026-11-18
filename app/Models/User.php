<?php

namespace App\Models;

use App\Notifications\ResetPasswordOtpNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token', 'password_reset_otp'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, HasRoles, HasUlids;

    protected $fillable = [
        'name',
        'email',
        'password',
        'password_reset_otp',
        'password_reset_otp_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_reset_otp_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function sendPasswordResetOtpNotification(): void
    {
        $otp = sprintf('%06d', random_int(0, 999999));

        $this->forceFill([
            'password_reset_otp' => $otp,
            'password_reset_otp_expires_at' => now()->addMinutes(10),
        ])->save();

        $this->notify(new ResetPasswordOtpNotification($otp));
    }
}
