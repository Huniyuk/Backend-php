<?php

namespace App\Models;

use App\Notifications\ProfileSecurityOtpNotification;
use App\Notifications\ResetPasswordOtpNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token', 'password_reset_otp', 'security_otp', 'google_id', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_timestamp'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, HasRoles, HasUlids, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'phone_number',
        'alamat_domisili',
        'avatar',
        'password',
        'account_status',
        'rejection_reason',
        'approved_at',
        'approved_by',
        'password_reset_otp',
        'password_reset_otp_expires_at',
        'security_otp',
        'security_otp_expires_at',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'two_factor_last_timestamp',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password_reset_otp_expires_at' => 'datetime',
            'security_otp_expires_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_last_timestamp' => 'integer',
            'password' => 'hashed',
        ];
    }

    /**
     * Email selalu disimpan huruf kecil supaya unik dan pencarian konsisten
     * (Postgres membandingkan string secara case-sensitive).
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)),
        );
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    public function isPendingApproval(): bool
    {
        return ($this->account_status ?? 'active') === 'pending_approval';
    }

    public function isRejected(): bool
    {
        return ($this->account_status ?? 'active') === 'rejected';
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
