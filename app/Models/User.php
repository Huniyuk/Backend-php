<?php

namespace App\Models;

use App\Notifications\ProfileSecurityOtpNotification;
use App\Notifications\ResetPasswordOtpNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token', 'password_reset_otp', 'security_otp', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, HasRoles, HasUlids;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'phone_number',
        'avatar',
        'password',
        'password_reset_otp',
        'password_reset_otp_expires_at',
        'security_otp',
        'security_otp_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_reset_otp_expires_at' => 'datetime',
            'security_otp_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function kost(): HasOne
    {
        return $this->hasOne(Kost::class, 'user_id');
    }

    public function kosts(): HasMany
    {
        return $this->hasMany(Kost::class, 'user_id');
    }

    public function ownerKosts(): HasMany
    {
        return $this->hasMany(OwnerKost::class, 'user_id');
    }

    public function kostUsers(): HasMany
    {
        return $this->hasMany(KostUser::class, 'user_id');
    }




    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'user_id');
    }

    public function tagihanSewas(): HasMany
    {
        return $this->hasMany(TagihanSewa::class, 'user_id');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function pengaturanNotifikasi(): HasOne
    {
        return $this->hasOne(PengaturanNotifikasi::class, 'user_id');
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

    public function sendProfileSecurityOtpNotification(): void
    {
        $otp = sprintf('%06d', random_int(0, 999999));

        $this->forceFill([
            'security_otp' => $otp,
            'security_otp_expires_at' => now()->addMinute(),
        ])->save();

        $this->notify(new ProfileSecurityOtpNotification($otp));
    }
}
