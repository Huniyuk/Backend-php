<?php

namespace App\Services;

use App\Mail\ContactMessageMail;
use App\Services\Contracts\ContactServiceInterface;
use Illuminate\Support\Facades\Mail;

class ContactService implements ContactServiceInterface
{
    public function sendContactMessage(array $data): array
    {
        $name = trim((string) $data['name']);
        $email = trim((string) $data['email']);
        $phone = trim((string) $data['phone']);
        $source = isset($data['source']) && trim((string) $data['source']) !== ''
            ? trim((string) $data['source'])
            : null;
        $message = trim((string) $data['message']);
        $submittedAt = now('Asia/Jakarta')->format('d M Y, H:i') . ' WIB';

        $payload = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'source' => $source,
            'message' => $message,
            'submitted_at' => $submittedAt,
            'whatsapp_url' => $this->buildWhatsAppUrl($phone),
        ];

        $recipient = (string) config('mail.contact_to', 'huniyukk@gmail.com');

        Mail::to($recipient)->send(new ContactMessageMail($payload));

        return [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'source' => $source,
            'submitted_at' => $submittedAt,
        ];
    }

    private function buildWhatsAppUrl(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits;
    }
}
