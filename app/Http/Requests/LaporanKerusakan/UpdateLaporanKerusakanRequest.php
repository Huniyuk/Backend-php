<?php

namespace App\Http\Requests\LaporanKerusakan;

use App\Enums\KategoriKerusakan;
use App\Enums\PrioritasLaporanKerusakan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLaporanKerusakanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kost_id'        => ['nullable', 'uuid', 'exists:kosts,kost_id'],
            'kamar_id'       => ['nullable', 'uuid', 'exists:kamar,kamar_id'],
            'kamar_nomor'    => ['nullable', 'string', 'max:100'],
            'kategori'       => ['sometimes', 'required', 'string', Rule::in(KategoriKerusakan::values())],
            'judul'          => ['sometimes', 'required', 'string', 'max:255'],
            'deskripsi'      => ['sometimes', 'required', 'string', 'max:500'],
            'prioritas'      => ['nullable', 'string', Rule::in(PrioritasLaporanKerusakan::values())],
            'kontak_pelapor' => ['nullable', 'string', 'max:30'],
            'is_draft'       => ['nullable', 'boolean'],
            'bukti_files'    => ['nullable', 'array', 'max:5'],
            'bukti_files.*'  => ['file', 'mimes:jpeg,jpg,png,mp4,mov', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori.required'    => 'Kategori kerusakan wajib dipilih.',
            'kategori.in'          => 'Kategori kerusakan yang dipilih tidak valid.',
            'judul.required'       => 'Atas masalah apa / judul laporan wajib diisi.',
            'judul.max'            => 'Judul laporan tidak boleh lebih dari 255 karakter.',
            'deskripsi.required'   => 'Deskripsi detail kerusakan wajib diisi.',
            'deskripsi.max'        => 'Deskripsi detail kerusakan maksimal 500 karakter.',
            'bukti_files.max'      => 'Unggah bukti maksimal 5 file.',
            'bukti_files.*.mimes'  => 'Format file bukti harus berupa JPG, PNG, MP4, atau MOV.',
            'bukti_files.*.max'    => 'Ukuran masing-masing file bukti maksimal 10MB.',
            'kost_id.exists'       => 'Data kost tidak ditemukan.',
        ];
    }
}
