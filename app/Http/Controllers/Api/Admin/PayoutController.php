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

    /**
     * @OA\Get(
     *     path="/admin/payouts",
     *     tags={"Admin Payout"},
     *     summary="Daftar pengajuan pencairan seluruh owner",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"pending", "approved", "completed", "rejected"})),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", maximum=100, default=15)),
     *     @OA\Response(response=200, description="Daftar pengajuan pencairan dengan data owner."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden")
     * )
     */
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

    /**
     * @OA\Patch(
     *     path="/admin/payouts/{id}/complete",
     *     tags={"Admin Payout"},
     *     summary="Selesaikan pencairan dana",
     *     description="Menandai payout selesai dan mencatat mutasi debit. Idempoten untuk payout yang sudah selesai.",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(ref="#/components/schemas/CompletePayoutRequest")
     *     ),
     *     @OA\Response(response=200, description="Pencairan selesai diproses."),
     *     @OA\Response(response=404, description="Payout tidak ditemukan."),
     *     @OA\Response(response=422, description="Payout sudah ditolak."),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden")
     * )
     */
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

    /**
     * @OA\Patch(
     *     path="/admin/payouts/{id}/reject",
     *     tags={"Admin Payout"},
     *     summary="Tolak pencairan dana",
     *     description="Saldo yang ditahan dikembalikan ke dompet owner.",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(ref="#/components/schemas/RejectPayoutRequest")
     *     ),
     *     @OA\Response(response=200, description="Pencairan ditolak dan saldo dikembalikan."),
     *     @OA\Response(response=404, description="Payout tidak ditemukan."),
     *     @OA\Response(response=422, description="Payout sudah selesai."),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden")
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/admin/revenue",
     *     tags={"Admin Payout"},
     *     summary="Rekap pendapatan platform",
     *     description="Total GMV, fee platform, net owner, saldo dompet, dan total pencairan.",
     *     security={{"sanctum": {}}},
     *     @OA\Response(response=200, description="Rekap pendapatan platform."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
     *     @OA\Response(response=403, ref="#/components/responses/Forbidden")
     * )
     */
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
