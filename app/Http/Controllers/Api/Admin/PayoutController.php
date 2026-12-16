<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerWallet;
use App\Models\PayoutRequest;
use App\Models\WalletMutation;
use App\Services\Contracts\WalletLedgerServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayoutController extends Controller
{
    public function __construct(
        protected WalletLedgerServiceInterface $walletLedger
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $status = $request->query('status');

        $paginator = PayoutRequest::query()
            ->with(['owner:id,name,email,phone_number'])
            ->when(
                in_array($status, ['pending', 'approved', 'completed', 'rejected'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->latest()
            ->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            $paginator->items(),
            'Daftar pengajuan pencairan dana seluruh owner berhasil dimuat.'
        );
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'proof_url'    => ['nullable', 'string', 'max:255'],
            'admin_note'   => ['nullable', 'string', 'max:1000'],
            'transfer_fee' => ['nullable', 'integer', 'min:0'],
        ]);

        $payout = PayoutRequest::query()->findOrFail($id);

        $updated = $this->walletLedger->completePayout(
            $payout,
            $validated['proof_url'] ?? null,
            $validated['admin_note'] ?? null,
            (int) ($validated['transfer_fee'] ?? 0)
        );

        return $this->successResponse(
            $updated,
            'Pencairan dana berhasil diselesaikan dan mutasi debit telah dicatat.'
        );
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $payout = PayoutRequest::query()->findOrFail($id);

        $updated = $this->walletLedger->rejectPayout(
            $payout,
            $validated['admin_note'] ?? null
        );

        return $this->successResponse(
            $updated,
            'Pengajuan pencairan ditolak dan saldo telah dikembalikan ke dompet owner.'
        );
    }

    public function revenue(): JsonResponse
    {
        $credits = WalletMutation::query()->where('type', 'credit');
        $totalGmv = (int) (clone $credits)->sum('gross_amount');
        $totalPlatformFee = (int) (clone $credits)->sum('fee_amount');
        $totalOwnerNet = (int) (clone $credits)->sum('net_amount');

        $totalWalletBalance = (int) OwnerWallet::query()->sum('balance');
        $totalPendingPayout = (int) PayoutRequest::query()
            ->whereIn('status', ['pending', 'approved'])
            ->sum('amount');
        $totalCompletedPayout = (int) PayoutRequest::query()
            ->where('status', 'completed')
            ->sum('amount');

        return $this->successResponse([
            'total_gmv'              => $totalGmv,
            'total_platform_fee'     => $totalPlatformFee,
            'total_owner_net'        => $totalOwnerNet,
            'total_wallet_balance'   => $totalWalletBalance,
            'total_pending_payout'   => $totalPendingPayout,
            'total_completed_payout' => $totalCompletedPayout,
        ], 'Rekap pendapatan platform berhasil dimuat.');
    }
}
