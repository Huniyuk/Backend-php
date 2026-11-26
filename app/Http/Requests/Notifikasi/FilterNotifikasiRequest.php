<?php

namespace App\Http\Requests\Notifikasi;

use App\Enums\KategoriNotifikasi;
use Illuminate\Foundation\Http\FormRequest;

class FilterNotifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori'      => ['nullable', 'string'],
            'status'        => ['nullable', 'string'],
            'rentang_waktu' => ['nullable', 'string'],
            'waktu'         => ['nullable', 'string'],
            'search'        => ['nullable', 'string', 'max:100'],
            'q'             => ['nullable', 'string', 'max:100'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'          => ['nullable', 'integer', 'min:1'],
            'user_id'       => ['nullable', 'string'],
            'role'          => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Sinkronisasi alias search 'q' ke 'search'
        if ($this->filled('q') && !$this->filled('search')) {
            $this->merge(['search' => $this->input('q')]);
        }

        // Sinkronisasi alias rentang waktu 'waktu' ke 'rentang_waktu'
        if ($this->filled('waktu') && !$this->filled('rentang_waktu')) {
            $this->merge(['rentang_waktu' => $this->input('waktu')]);
        }

        // Normalisasi alias kategori umum
        if ($this->filled('kategori')) {
            $rawKategori = strtolower(trim((string) $this->input('kategori')));
            $normalizedKategori = match ($rawKategori) {
                'tagihan', 'pembayaran', 'tagihan_pembayaran'       => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                'info', 'kamar', 'fasilitas', 'info_kamar',
                'info_kamar_fasilitas', 'info_kamar_dan_fasilitas' => KategoriNotifikasi::INFO_KAMAR->value,
                'laporan', 'keluhan', 'laporan_keluhan'             => KategoriNotifikasi::LAPORAN_KELUHAN->value,
                'promo', 'komunitas', 'promo_komunitas'             => KategoriNotifikasi::PROMO_KOMUNITAS->value,
                default                                            => $rawKategori,
            };
            $this->merge(['kategori' => $normalizedKategori]);
        }

        // Normalisasi status pembacaan
        if ($this->filled('status')) {
            $rawStatus = strtolower(trim((string) $this->input('status')));
            $normalizedStatus = match ($rawStatus) {
                'unread', 'belum', 'belum_dibaca' => 'belum_dibaca',
                'read', 'sudah', 'sudah_dibaca'   => 'sudah_dibaca',
                'all', 'semua'                    => 'semua',
                default                           => $rawStatus,
            };
            $this->merge(['status' => $normalizedStatus]);
        }

        // Normalisasi rentang waktu
        if ($this->filled('rentang_waktu')) {
            $rawWaktu = strtolower(trim((string) $this->input('rentang_waktu')));
            $normalizedWaktu = match ($rawWaktu) {
                'hari_ini', 'today', '1_hari', '1'                         => 'hari_ini',
                'kemarin', 'yesterday'                                     => 'kemarin',
                '7_hari', '7hari', '7_days', '7', 'seminggu', '1_minggu'    => '7_hari',
                '30_hari', '30hari', '30_days', '30', 'sebulan', '1_bulan' => '30_hari',
                'all', 'semua'                                             => 'semua',
                default                                                    => $rawWaktu,
            };
            $this->merge(['rentang_waktu' => $normalizedWaktu]);
        }
    }
}
