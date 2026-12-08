<?php

namespace App\Http\Resources;

use App\Enums\StatusTagihan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PenghuniKamarResource extends JsonResource
{
    private const BULAN_PENDEK = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->relationLoaded('user') ? $this->user : null;
        $tagihan = $this->relationLoaded('tagihan') ? $this->tagihan : null;
        $statusTagihan = $tagihan?->status;

        return [
            'id'                => $user?->id,
            'reservasi_id'      => $this->id,
            'nama'              => $user?->name,
            'name'              => $user?->name,
            'inisial'           => $this->buildInitials($user?->name),
            'email'             => $user?->email,
            'phone_number'      => $user?->phone_number,
            'avatar'            => $this->resolveAvatarUrl($user?->avatar),
            'tanggal_masuk'     => $this->tanggal_masuk,
            'tanggal_keluar'    => $this->tanggal_keluar,
            'durasi_bulan'      => $this->durasi_bulan,
            'masa_sewa_label'   => $this->buildMasaSewaLabel(),
            'jumlah_penghuni'   => $this->jumlah_penghuni ?? 1,
            'nama_penghuni'     => $this->nama_penghuni,
            'status_sewa'       => $this->status,
            'status_pembayaran' => $statusTagihan ?? 'belum_ditagih',
            'sudah_lunas'       => $statusTagihan === StatusTagihan::LUNAS->value,
            'label_pembayaran'  => match ($statusTagihan) {
                StatusTagihan::LUNAS->value               => 'Lunas Bulan Ini',
                StatusTagihan::SEDANG_DIPROSES->value     => 'Sedang Diproses',
                StatusTagihan::MENUNGGU_PEMBAYARAN->value => 'Menunggu Pembayaran',
                StatusTagihan::KADALUARSA->value          => 'Kadaluarsa',
                StatusTagihan::BATAL->value               => 'Dibatalkan',
                default                                   => 'Belum Ditagih',
            },
            'tagihan'           => $tagihan ? [
                'id'            => $tagihan->id,
                'nomor_tagihan' => $tagihan->nomor_tagihan,
                'nomor_invoice' => $tagihan->nomor_invoice,
                'status'        => $tagihan->status,
                'total_tagihan' => $tagihan->total_tagihan,
                'jatuh_tempo'   => $tagihan->jatuh_tempo?->toISOString(),
                'tanggal_bayar' => $tagihan->tanggal_bayar?->toISOString(),
            ] : null,
        ];
    }

    protected function resolveAvatarUrl(?string $avatar): ?string
    {
        if (empty($avatar)) {
            return null;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return $avatar;
        }

        return Storage::disk('public')->url($avatar);
    }

    protected function buildInitials(?string $name): ?string
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return null;
        }

        $words = preg_split('/\s+/', $trimmed) ?: [];
        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($trimmed, 0, 2));
    }

    protected function buildMasaSewaLabel(): ?string
    {
        if (empty($this->tanggal_keluar)) {
            return null;
        }

        $keluar = Carbon::parse($this->tanggal_keluar);
        $bulan = self::BULAN_PENDEK[$keluar->month] ?? $keluar->format('M');
        $durasi = max(1, (int) ($this->durasi_bulan ?? 1));

        return "Hingga {$bulan} {$keluar->year} ({$durasi} Bln)";
    }
}
