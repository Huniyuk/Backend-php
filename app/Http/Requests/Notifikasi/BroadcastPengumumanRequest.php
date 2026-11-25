<?php

namespace App\Http\Requests\Notifikasi;

use Illuminate\Foundation\Http\FormRequest;

class BroadcastPengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kost_id'       => ['nullable', 'string', 'exists:kosts,kost_id'],
            'judul'         => ['required', 'string', 'max:255'],
            'pesan'         => ['required', 'string'],
            'label_badge'   => ['nullable', 'string', 'max:50'],
            'actions'       => ['nullable', 'array'],
            'data_tambahan' => ['nullable', 'array'],
        ];
    }
}
