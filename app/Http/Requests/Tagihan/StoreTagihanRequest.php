<?php

namespace App\Http\Requests\Tagihan;

use Illuminate\Foundation\Http\FormRequest;

class StoreTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'                   => ['required', 'string', 'exists:users,id'],
            'kost_id'                   => ['required', 'uuid', 'exists:kosts,kost_id'],
            'kamar_id'                  => ['nullable', 'uuid', 'exists:kamar,kamar_id'],
            'kamar_nomor'               => ['required_without:kamar_id', 'nullable', 'string', 'max:100'],
            'periode_sewa_mulai'        => ['required', 'date'],
            'periode_sewa_selesai'      => ['required', 'date', 'after:periode_sewa_mulai'],
            'jatuh_tempo'               => ['required', 'date'],
            'biaya_sewa'                => ['required_without:kamar_id', 'nullable', 'integer', 'min:0'],
            'biaya_listrik_air'         => ['nullable', 'integer', 'min:0'],
            'biaya_kebersihan_keamanan' => ['nullable', 'integer', 'min:0'],
            'diskon'                    => ['nullable', 'integer', 'min:0'],
            'catatan'                   => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required'              => 'Penghuni yang ditagih wajib dipilih.',
            'kost_id.required'              => 'Kost wajib dipilih.',
            'kamar_nomor.required'          => 'Nomor / nama kamar wajib diisi.',
            'periode_sewa_mulai.required'   => 'Periode sewa mulai wajib diisi.',
            'periode_sewa_selesai.required' => 'Periode sewa selesai wajib diisi.',
            'periode_sewa_selesai.after'    => 'Periode sewa selesai harus setelah tanggal mulai.',
            'jatuh_tempo.required'          => 'Batas jatuh tempo tagihan wajib diisi.',
            'biaya_sewa.required'           => 'Biaya sewa pokok wajib diisi.',
        ];
    }
}
