<?php

namespace App\Services;

use App\Models\Kost;
use App\Models\KostUser;
use App\Models\OwnerWallet;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Models\WalletMutation;
use App\Services\Contracts\OwnerDashboardServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;

class OwnerDashboardService implements OwnerDashboardServiceInterface
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const MONTH_LABELS = [
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Agu',
        9  => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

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
        $totalMaintenance = 0;
        $monthlyTarget = 0;
        $lantaiSet = collect();
        $kostUnitMap = [];

        foreach ($kosts as $kost) {
            $kostUnits = 0;
            if ($kost->kamars->isNotEmpty()) {
                $kostUnits = (int) $kost->kamars->sum('jumlah_unit');
                $totalKamar += $kostUnits;
                $totalKosong += (int) $kost->kamars
                    ->where('status_kamar', '!=', 'maintenance')
                    ->sum('sisa_unit');
                $totalMaintenance += (int) $kost->kamars
                    ->where('status_kamar', 'maintenance')
                    ->sum('jumlah_unit');
                $monthlyTarget += (int) $kost->kamars->sum(
                    fn ($kamar) => (int) ($kamar->harga_sewa_per_bulan ?? 0) * (int) ($kamar->jumlah_unit ?? 0)
                );

                $lantaiSet = $lantaiSet->merge(
                    $kost->kamars->pluck('lantai')->filter(fn ($v) => $v !== null && trim((string) $v) !== '')
                );
            } else {
                $jumlahKamar = max(0, (int) ($kost->jumlah_kamar ?? 0));
                $sisaKamar = $kost->sisa_kamar !== null ? max(0, (int) $kost->sisa_kamar) : $jumlahKamar;

                $kostUnits = $jumlahKamar;
                $totalKamar += $jumlahKamar;
                $totalKosong += min($jumlahKamar, $sisaKamar);
                $monthlyTarget += $jumlahKamar * max(0, (int) ($kost->harga ?? 0));
            }

            $kostUnitMap[$kost->kost_id] = $kostUnits;
        }

        $totalKosong = min($totalKamar, max(0, $totalKosong));
        $totalMaintenance = min(max(0, $totalKamar - $totalKosong), max(0, $totalMaintenance));
        $totalTerisi = max(0, $totalKamar - $totalKosong - $totalMaintenance);

        $persentaseSiapSewa = $totalKamar > 0 ? round(($totalKosong / $totalKamar) * 100, 1) : 0.0;
        $persentaseOkupansi = $totalKamar > 0 ? round(($totalTerisi / $totalKamar) * 100, 1) : 0.0;
        $persentaseMaintenance = $totalKamar > 0 ? round(($totalMaintenance / $totalKamar) * 100, 1) : 0.0;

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

        $wallet = OwnerWallet::query()->where('owner_id', $owner->id)->first();
        $balance = (int) ($wallet?->balance ?? 0);

        $nowWib = Carbon::now(self::TIMEZONE);
        $startThisMonth = $nowWib->copy()->startOfMonth()->utc();
        $endThisMonth = $nowWib->copy()->endOfMonth()->utc();
        $startLastMonth = $nowWib->copy()->subMonthNoOverflow()->startOfMonth()->utc();
        $endLastMonth = $nowWib->copy()->subMonthNoOverflow()->endOfMonth()->utc();

        $monthlyIncome = 0;
        $lastMonthIncome = 0;
        $kostIncomeMap = [];

        if ($wallet) {
            $thisMonthQuery = WalletMutation::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', 'credit')
                ->whereBetween('created_at', [$startThisMonth, $endThisMonth])
                ->when($kostId, fn ($q) => $q->where('kost_id', $kostId));

            $monthlyIncome = (int) (clone $thisMonthQuery)->sum('net_amount');

            $lastMonthIncome = (int) WalletMutation::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', 'credit')
                ->whereBetween('created_at', [$startLastMonth, $endLastMonth])
                ->when($kostId, fn ($q) => $q->where('kost_id', $kostId))
                ->sum('net_amount');

            $kostIncomeMap = (clone $thisMonthQuery)
                ->whereNotNull('kost_id')
                ->get(['kost_id', 'net_amount'])
                ->groupBy('kost_id')
                ->map(fn ($rows) => (int) $rows->sum('net_amount'))
                ->all();
        }

        $incomeGrowthPct = $this->calculateGrowthPercent($monthlyIncome, $lastMonthIncome);
        $targetPct = $monthlyTarget > 0 ? round(($monthlyIncome / $monthlyTarget) * 100, 1) : 0.0;

        $pendingPayouts = PayoutRequest::query()
            ->where('owner_id', $owner->id)
            ->whereIn('status', ['pending', 'approved'])
            ->get(['amount']);

        $pendingPayoutAmount = (int) $pendingPayouts->sum('amount');
        $pendingPayoutCount = $pendingPayouts->count();

        $kontribusiPerKost = $kosts
            ->map(function (Kost $kost) use ($kostUnitMap, $kostIncomeMap): array {
                return [
                    'kost_id'              => $kost->kost_id,
                    'nama_kost'            => $kost->nama_kost,
                    'total_kamar'          => (int) ($kostUnitMap[$kost->kost_id] ?? 0),
                    'pendapatan_bulan_ini' => (int) ($kostIncomeMap[$kost->kost_id] ?? 0),
                ];
            })
            ->sortByDesc('pendapatan_bulan_ini')
            ->values()
            ->all();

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
            'saldo_siap_tarik' => [
                'balance'    => $balance,
                'growth_pct' => $incomeGrowthPct,
            ],
            'pendapatan_bulan_ini' => [
                'nominal'           => $monthlyIncome,
                'target'            => $monthlyTarget,
                'persentase_target' => $targetPct,
                'growth_pct'        => $incomeGrowthPct,
            ],
            'sedang_dicairkan' => [
                'total_nominal'     => $pendingPayoutAmount,
                'jumlah_permintaan' => $pendingPayoutCount,
            ],
            'okupansi_kamar' => [
                'total'                  => $totalKamar,
                'terisi'                 => $totalTerisi,
                'kosong'                 => $totalKosong,
                'maintenance'            => $totalMaintenance,
                'persentase_terisi'      => $persentaseOkupansi,
                'persentase_kosong'      => $persentaseSiapSewa,
                'persentase_maintenance' => $persentaseMaintenance,
            ],
            'kontribusi_per_kos' => $kontribusiPerKost,
        ];
    }

    public function getRevenueStats(
        User $owner,
        string $period = 'yearly',
        ?int $year = null,
        ?int $month = null,
        ?string $kostId = null,
        string $tab = 'pendapatan'
    ): array {
        if ($kostId !== null) {
            /** @var Kost $selectedKost */
            $selectedKost = Kost::query()
                ->with('ownerKosts')
                ->where('kost_id', $kostId)
                ->firstOrFail();

            Gate::forUser($owner)->authorize('viewOwned', $selectedKost);
        }

        $normalizedPeriod = $period === 'monthly' ? 'monthly' : 'yearly';
        $normalizedTab = in_array($tab, ['transaksi', 'pendapatan', 'penarikan'], true) ? $tab : 'pendapatan';

        $nowWib = Carbon::now(self::TIMEZONE);
        $targetYear = $year ?: (int) $nowWib->year;
        $targetMonth = $normalizedPeriod === 'monthly'
            ? max(1, min(12, $month ?: (int) $nowWib->month))
            : null;

        if ($normalizedPeriod === 'monthly') {
            $startLocal = Carbon::create($targetYear, $targetMonth, 1, 0, 0, 0, self::TIMEZONE);
            $endLocal = $startLocal->copy()->endOfMonth();
            $daysInMonth = $startLocal->daysInMonth;
            $buckets = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $buckets[$d] = ['label' => (string) $d, 'value' => 0];
            }
        } else {
            $startLocal = Carbon::create($targetYear, 1, 1, 0, 0, 0, self::TIMEZONE);
            $endLocal = $startLocal->copy()->endOfYear();
            $buckets = [];
            for ($m = 1; $m <= 12; $m++) {
                $buckets[$m] = ['label' => self::MONTH_LABELS[$m], 'value' => 0];
            }
        }

        $wallet = OwnerWallet::query()->where('owner_id', $owner->id)->first();
        $total = 0;

        if ($wallet) {
            $type = $normalizedTab === 'penarikan' ? 'debit' : 'credit';

            $mutations = WalletMutation::query()
                ->where('wallet_id', $wallet->id)
                ->where('type', $type)
                ->whereBetween('created_at', [$startLocal->copy()->utc(), $endLocal->copy()->utc()])
                ->when(
                    $kostId && $normalizedTab !== 'penarikan',
                    fn ($q) => $q->where('kost_id', $kostId)
                )
                ->get(['net_amount', 'created_at']);

            foreach ($mutations as $mutation) {
                $localTime = Carbon::parse($mutation->created_at)->setTimezone(self::TIMEZONE);
                $bucketKey = $normalizedPeriod === 'monthly'
                    ? (int) $localTime->day
                    : (int) $localTime->month;

                if (!isset($buckets[$bucketKey])) {
                    continue;
                }

                $increment = $normalizedTab === 'transaksi' ? 1 : (int) $mutation->net_amount;
                $buckets[$bucketKey]['value'] += $increment;
                $total += $increment;
            }
        }

        return [
            'period'   => $normalizedPeriod,
            'tab'      => $normalizedTab,
            'year'     => $targetYear,
            'month'    => $targetMonth,
            'kost_id'  => $kostId,
            'timezone' => self::TIMEZONE,
            'total'    => $total,
            'series'   => array_values($buckets),
        ];
    }

    private function calculateGrowthPercent(int $current, int $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
