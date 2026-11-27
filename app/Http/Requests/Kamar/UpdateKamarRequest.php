<?php

namespace App\Http\Requests\Kamar;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_kamar'                => ['sometimes', 'required', 'string', 'max:120'],
            'nomor_kamar'               => ['nullable', 'string', 'max:50'],
            'tipe_kamar'                => ['nullable', 'string', 'max:60'],
            'lantai'                    => ['nullable', 'string', 'max:30'],
            'ukuran_kamar'              => ['nullable', 'string', 'max:50'],
            'harga_sewa_per_bulan'      => ['sometimes', 'required', 'integer', 'min:0'],
            'biaya_listrik_air'         => ['nullable', 'integer', 'min:0'],
            'biaya_kebersihan_keamanan' => ['nullable', 'integer', 'min:0'],
            'diskon_persen'             => ['nullable', 'integer', 'min:0', 'max:100'],
            'diskon_nominal'            => ['nullable', 'integer', 'min:0'],
            'kapasitas_maks'            => ['nullable', 'integer', 'min:1', 'max:10'],
            'jumlah_unit'               => ['nullable', 'integer', 'min:1', 'max:1000'],
            'sisa_unit'                 => ['nullable', 'integer', 'min:0', 'max:1000'],
            'status_kamar'              => ['nullable', Rule::in(['tersedia', 'terisi', 'maintenance'])],
            'deskripsi_kamar'           => ['nullable', 'string'],
            'fasilitas_ids'             => ['nullable', 'array'],
            'fasilitas_ids.*'           => ['uuid', 'exists:fasilitas,fasilitas_id'],
            'fasilitas'                 => ['nullable', 'array'],
            'fasilitas.*'               => ['string', 'max:100'],
            'nama_fasilitas'            => ['nullable', 'string'],
            'media'                     => ['nullable', 'array', 'max:10'],
            'media.*'                   => ['file', 'mimes:jpeg,jpg,png,webp,mp4,mov,avi,webm', 'max:51200'],
            'foto_kamar'                => ['nullable', 'array', 'max:10'],
            'foto_kamar.*'              => ['file', 'mimes:jpeg,jpg,png,webp,mp4,mov,avi,webm', 'max:51200'],
            'hapus_media_ids'           => ['nullable', 'array'],
            'hapus_media_ids.*'         => ['string'],
            'foto_utama_id'             => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kamar.required'           => 'Nama kamar tidak boleh kosong.',
            'harga_sewa_per_bulan.integer'  => 'Harga sewa per bulan harus berupa angka.',
            'diskon_persen.max'             => 'Diskon persen maksimal 100%.',
            'status_kamar.in'               => 'Status kamar harus bernilai tersedia, terisi, atau maintenance.',
            'fasilitas_ids.*.exists'        => 'Fasilitas yang dipilih tidak ditemukan.',
        ];
    }
}
