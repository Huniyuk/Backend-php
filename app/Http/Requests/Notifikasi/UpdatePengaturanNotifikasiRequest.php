<?php

namespace App\Http\Requests\Notifikasi;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengaturanNotifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'notif_tagihan'    => ['sometimes', 'boolean'],
            'notif_laporan'    => ['sometimes', 'boolean'],
            'notif_info_kamar' => ['sometimes', 'boolean'],
            'notif_promo'      => ['sometimes', 'boolean'],
            'email_notif'      => ['sometimes', 'boolean'],
            'whatsapp_notif'   => ['sometimes', 'boolean'],
        ];
    }
}
