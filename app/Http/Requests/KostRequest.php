<?php

namespace App\Http\Requests;

use App\Support\PublicStorageUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $presence = ($this->isMethod('patch') || $this->isMethod('put'))
            ? 'sometimes|required'
            : 'required';

        return [
            'kost_id' => 'nullable|string',
            'id' => 'nullable|string',
            'nama_kost' => "{$presence}|max:100|string",
            'jumlah_kamar' => "{$presence}|integer",
            'status_kamar' => "{$presence}|string",
            'alamat' => 'nullable|string',
            'harga' => 'nullable|integer|min:0',
            'biaya_listrik_air' => 'nullable|integer|min:0',
            'biaya_kebersihan_keamanan' => 'nullable|integer|min:0',
            'diskon_persen' => 'nullable|integer|min:0|max:100',
            'diskon_nominal' => 'nullable|integer|min:0',
            'kapasitas_per_kamar' => 'nullable|integer|min:1|max:10',
            'deskripsi' => 'nullable|string',
            'status_verifikasi' => ['nullable', Rule::in(['pending', 'terverifikasi', 'perlu_revisi', 'ditolak'])],
            'catatan_admin' => 'nullable|string',
            'foto_kost' => [
                'nullable',
                'string',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && PublicStorageUrl::isUnsplashPageUrl($value)) {
                        $fail('URL foto kos harus berupa link gambar langsung, bukan halaman web Unsplash.');
                    }
                },
            ],
            'media' => 'nullable|array',
            'media.*' => ['file', 'mimes:jpeg,png,jpg,webp,mp4,mov,avi,webm', 'max:51200'],
            'hapus_media_ids' => 'nullable|array',
            'hapus_media_ids.*' => 'string',
            'foto_utama_id' => 'nullable|string',
            'kategori_id' => 'nullable|string',
            'nama_kategori' => 'nullable|string',
            'sisa_kamar' => 'nullable|integer',
            'nama_fasilitas' => 'nullable|string'
        ];
    }

    public function messages() {

        return [

            'nama_kost.required' => "nama kost harus diisi",
            'nama_kost.min' => 'nama kost harus kurang dari 15',
            'nama_kost.string' => 'nama kost harus berupa huruf',
            'media.*.file' => 'Setiap berkas media harus berupa file yang valid.',
            'media.*.mimes' => 'Format berkas media harus berupa foto (jpeg, png, jpg, webp) atau video (mp4, mov, avi, webm).',
            'media.*.max' => 'Ukuran setiap berkas media maksimal 50MB.',
            
            'jumlah_kamar.required' => 'jumlah_kamar harus diisi',
            'jumlah_kamar.integer' => 'jumlah kamar harus berupa angka',

            'status_kamar.required' => 'status kamar harus diisi',
            'status_kamar.string' => 'status kamar harus berupa huruf',
            'alamat.required' => 'alamat harus diisi',
            'alamat.string' => 'alamat harus berupa huruf',

            'harga.required' => 'harga harus diisi',
            'harga.integer' => 'harga harus berupa angka',

            'biaya_listrik_air.integer' => 'biaya listrik & air harus berupa angka',
            'biaya_listrik_air.min' => 'biaya listrik & air tidak boleh kurang dari 0',

            'biaya_kebersihan_keamanan.integer' => 'biaya kebersihan & keamanan harus berupa angka',
            'biaya_kebersihan_keamanan.min' => 'biaya kebersihan & keamanan tidak boleh kurang dari 0',

            'diskon_persen.integer' => 'diskon persen harus berupa angka',
            'diskon_persen.min' => 'diskon persen minimal 0%',
            'diskon_persen.max' => 'diskon persen maksimal 100%',

            'diskon_nominal.integer' => 'diskon nominal harus berupa angka',
            'diskon_nominal.min' => 'diskon nominal tidak boleh kurang dari 0',

            'kapasitas_per_kamar.integer' => 'kapasitas per kamar harus berupa angka',
            'kapasitas_per_kamar.min' => 'kapasitas per kamar minimal 1 orang',
            'kapasitas_per_kamar.max' => 'kapasitas per kamar maksimal 10 orang',

            'deskripsi.required' => 'deskripsi harus diisi',
            'deskripsi.string' => 'deskripsi tidak boleh angka semua',

            'nama_fasilitas.required' => 'nama fasilitas harus diisi',
            'nama_fasilitas.string' => 'nama fasilitas harus berupa huruf'
            

        ];

    }
}
