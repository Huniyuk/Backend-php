<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProfileSecurityOtpNotification extends Notification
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
            ->subject('[Huniyuk] Kode OTP Ubah Password')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Kami menerima permintaan verifikasi untuk mengubah kata sandi akun Huniyuk Anda.')
            ->line('Gunakan kode OTP berikut untuk melanjutkan:')
            ->line('# ' . $this->otp)
            ->line('Kode OTP ini berlaku selama 1 menit.')
            ->line('Jangan berikan kode ini kepada siapa pun demi keamanan akun Anda.')
            ->line('Jika Anda tidak merasa melakukan permintaan ini, segera amankan akun Anda.')
            ->salutation("Salam hangat,\nTim Huniyuk");
    }

    public function toArray(object $notifiable): array
    {
        return [
            'otp' => $this->otp,
        ];
    }
}
