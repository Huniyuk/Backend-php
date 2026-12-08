<?php

namespace App\Services;

use App\Models\Kost;
use App\Models\KostUser;
use App\Models\User;
use App\Services\Contracts\OwnerDashboardServiceInterface;
use Illuminate\Support\Facades\Gate;

class OwnerDashboardService implements OwnerDashboardServiceInterface
{
    public function getDashboardSummary(User $owner, ?string $kostId = null): array
    {
        if ($kostId !== null) {
            /** @var Kost $selectedKost */
            $selectedKost = Kost::query()
                ->with('ownerKosts')
                ->where('kost_id', $kostId)
                ->firstOrFail();

            Gate::forUser($owner)->authorize('viewOwned', $selectedKost);
        }

        $kosts = Kost::query()
            ->with('kamars')
            ->where(function ($q) use ($owner): void {
                $q->where('user_id', $owner->id)
                    ->orWhereHas('ownerKosts', fn ($oq) => $oq->where('user_id', $owner->id));
            })
            ->when($kostId, fn ($q) => $q->where('kost_id', $kostId))
            ->get();

        $totalKamar = 0;
        $totalKosong = 0;
        $lantaiSet = collect();

        foreach ($kosts as $kost) {
            if ($kost->kamars->isNotEmpty()) {
                $totalKamar += (int) $kost->kamars->sum('jumlah_unit');
                $totalKosong += (int) $kost->kamars
                    ->where('status_kamar', '!=', 'maintenance')
                    ->sum('sisa_unit');

                $lantaiSet = $lantaiSet->merge(
                    $kost->kamars->pluck('lantai')->filter(fn ($v) => $v !== null && trim((string) $v) !== '')
                );
            } else {
                $jumlahKamar = max(0, (int) ($kost->jumlah_kamar ?? 0));
                $sisaKamar = $kost->sisa_kamar !== null ? max(0, (int) $kost->sisa_kamar) : $jumlahKamar;

                $totalKamar += $jumlahKamar;
                $totalKosong += min($jumlahKamar, $sisaKamar);
            }
        }

        $totalKosong = min($totalKamar, max(0, $totalKosong));
        $totalTerisi = max(0, $totalKamar - $totalKosong);

        $persentaseSiapSewa = $totalKamar > 0 ? round(($totalKosong / $totalKamar) * 100, 1) : 0.0;
        $persentaseOkupansi = $totalKamar > 0 ? round(($totalTerisi / $totalKamar) * 100, 1) : 0.0;

        $statusOkupansi = match (true) {
            $persentaseOkupansi >= 80 => 'Okupansi Tinggi',
            $persentaseOkupansi >= 50 => 'Okupansi Sedang',
            default                   => 'Okupansi Rendah',
        };

        $kostIds = $kosts->pluck('kost_id');
        $pengajuanBaru = $kostIds->isEmpty()
            ? 0
            : KostUser::query()
                ->whereIn('kost_id', $kostIds)
                ->where('status', 'pending')
                ->count();

        return [
            'kapasitas_properti' => [
                'total_kamar'   => $totalKamar,
                'jumlah_gedung' => $kosts->count(),
                'jumlah_lantai' => $lantaiSet->unique()->count(),
                'filter_gedung' => $kostId ? ($kosts->first()?->nama_kost ?? 'Gedung Dipilih') : 'Semua Gedung',
            ],
            'unit_siap_huni' => [
                'total_kosong'         => $totalKosong,
                'persentase_siap_sewa' => $persentaseSiapSewa,
            ],
            'tingkat_keterisian' => [
                'total_terisi'        => $totalTerisi,
                'persentase_okupansi' => $persentaseOkupansi,
                'status_okupansi'     => $statusOkupansi,
                'target_tercapai'     => $persentaseOkupansi >= 80,
            ],
            'reservasi_online' => [
                'pengajuan_baru'      => $pengajuanBaru,
                'perlu_respon_segera' => $pengajuanBaru > 0,
            ],
        ];
    }
}
