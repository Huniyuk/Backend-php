<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $otp
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[Huniyuk] Kode OTP Reset Password')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Kami menerima permintaan untuk mereset kata sandi akun Huniyuk Anda.')
            ->line('Gunakan kode OTP berikut untuk melanjutkan proses reset password:')
            ->line('# ' . $this->otp)
            ->line('Kode OTP ini berlaku selama 10 menit.')
            ->line('Jangan berikan kode ini kepada siapa pun demi keamanan akun Anda.')
            ->line('Jika Anda tidak merasa meminta reset password, silakan abaikan email ini. Akun Anda tetap aman.')
            ->salutation("Salam hangat,\nTim Huniyuk");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'otp' => $this->otp,
        ];
    }
}
