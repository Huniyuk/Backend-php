<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Kontak Baru - HuniYuk</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Plus Jakarta Sans',Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color:#0d9488;padding:28px 32px;color:#ffffff;">
                            <p style="margin:0 0 8px 0;font-size:11px;font-weight:700;letter-spacing:2.5px;text-transform:uppercase;color:#99f6e4;">
                                KONTAK KAMI
                            </p>
                            <h1 style="margin:0;font-size:22px;font-weight:800;line-height:1.3;color:#ffffff;">
                                Pesan Baru dari Website HuniYuk
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;width:180px;font-size:13px;font-weight:700;color:#475569;vertical-align:top;">
                                        Nama Lengkap
                                    </td>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">
                                        {{ $payload['name'] }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;width:180px;font-size:13px;font-weight:700;color:#475569;vertical-align:top;">
                                        Email Aktif
                                    </td>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">
                                        <a href="mailto:{{ $payload['email'] }}" style="color:#0d9488;text-decoration:none;font-weight:600;">
                                            {{ $payload['email'] }}
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;width:180px;font-size:13px;font-weight:700;color:#475569;vertical-align:top;">
                                        No. Handphone / WhatsApp
                                    </td>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">
                                        @if (!empty($payload['whatsapp_url']))
                                            <a href="{{ $payload['whatsapp_url'] }}" style="color:#0d9488;text-decoration:none;font-weight:600;">
                                                {{ $payload['phone'] }}
                                            </a>
                                        @else
                                            {{ $payload['phone'] }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;width:180px;font-size:13px;font-weight:700;color:#475569;vertical-align:top;">
                                        Sumber
                                    </td>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">
                                        {{ $payload['source'] ?: '-' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;width:180px;font-size:13px;font-weight:700;color:#475569;vertical-align:top;">
                                        Waktu Kirim
                                    </td>
                                    <td style="padding:10px 0;border-bottom:1px solid #e2e8f0;font-size:14px;color:#0f172a;">
                                        {{ $payload['submitted_at'] }}
                                    </td>
                                </tr>
                            </table>

                            <div style="margin-top:24px;">
                                <p style="margin:0 0 8px 0;font-size:13px;font-weight:700;color:#475569;">
                                    Pesan
                                </p>
                                <div style="padding:16px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;font-size:14px;line-height:1.6;color:#0f172a;">
                                    {!! nl2br(e($payload['message'])) !!}
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
                            Email ini dikirim otomatis dari halaman Kontak Kami HuniYuk. Balas email ini untuk langsung merespons pengirim.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
