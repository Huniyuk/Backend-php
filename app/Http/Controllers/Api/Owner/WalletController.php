<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use App\Models\WalletMutation;
use App\Services\Contracts\WalletLedgerServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        protected WalletLedgerServiceInterface $walletLedger
    ) {}

    /**
     * @OA\Get(
     *     path="/owner/wallet",
     *     tags={"Owner Wallet"},
     *     summary="Informasi dompet owner",
     *     description="Saldo, total pencairan yang sedang diproses, dan rekening bank tersimpan.",
     *     security={{"sanctum": {}}},
     *     @OA\Response(response=200, description="Data dompet owner."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function show(Request $request): JsonResponse
    {
        $wallet = $this->walletLedger->getOrCreateWallet($request->user()->id);

        $pendingAmount = (int) PayoutRequest::query()
            ->where('wallet_id', $wallet->id)
            ->whereIn('status', ['pending', 'approved'])
            ->sum('amount');

        return $this->successResponse([
            'id'                  => $wallet->id,
            'owner_id'            => $wallet->owner_id,
            'balance'             => $wallet->balance,
            'pending_payout'      => $pendingAmount,
            'bank_name'           => $wallet->bank_name,
            'bank_account_number' => $wallet->bank_account_number,
            'bank_account_holder' => $wallet->bank_account_holder,
            'updated_at'          => $wallet->updated_at?->toISOString(),
        ], 'Informasi dompet owner berhasil dimuat.');
    }

    /**
     * @OA\Get(
     *     path="/owner/mutations",
     *     tags={"Owner Wallet"},
     *     summary="Riwayat mutasi dompet owner",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string", enum={"credit", "debit"})),
     *     @OA\Parameter(name="kost_id", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", maximum=100, default=15)),
     *     @OA\Response(response=200, description="Daftar mutasi (dengan metadata paginasi)."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function mutations(Request $request): JsonResponse
    {
        $wallet = $this->walletLedger->getOrCreateWallet($request->user()->id);
        $perPage = max(1, min(100, (int) $request->query('per_page', $request->query('limit', 15))));
        $type = $request->query('type');
        $kostId = $request->query('kost_id');

        $paginator = WalletMutation::query()
            ->with(['kost:kost_id,nama_kost', 'tagihan:id,nomor_tagihan,kamar_nomor,user_id', 'tagihan.user:id,name'])
            ->where('wallet_id', $wallet->id)
            ->when(in_array($type, ['credit', 'debit'], true), fn ($q) => $q->where('type', $type))
            ->when(is_string($kostId) && $kostId !== '', fn ($q) => $q->where('kost_id', $kostId))
            ->latest()
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (WalletMutation $m): array {
            return [
                'id'           => $m->id,
                'type'         => $m->type,
                'category'     => $m->category,
                'kost_id'      => $m->kost_id,
                'nama_kost'    => $m->kost?->nama_kost,
                'nomor_kamar'  => $m->tagihan?->kamar_nomor,
                'penyewa'      => $m->tagihan?->user?->name,
                'gross_amount' => $m->gross_amount,
                'fee_amount'   => $m->fee_amount,
                'net_amount'   => $m->net_amount,
                'description'  => $m->description,
                'status'       => 'sukses',
                'created_at'   => $m->created_at?->toISOString(),
            ];
        })->values();

        return $this->paginatedResponse(
            $paginator,
            $items,
            'Riwayat mutasi dompet berhasil dimuat.'
        );
    }

    /**
     * @OA\Get(
     *     path="/owner/payouts",
     *     tags={"Owner Wallet"},
     *     summary="Daftar pengajuan pencairan dana owner",
     *     security={{"sanctum": {}}},
     *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"pending", "approved", "completed", "rejected"})),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", maximum=100, default=15)),
     *     @OA\Response(response=200, description="Daftar pengajuan pencairan."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function payouts(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));
        $status = $request->query('status');

        $paginator = PayoutRequest::query()
            ->where('owner_id', $request->user()->id)
            ->when(
                in_array($status, ['pending', 'approved', 'completed', 'rejected'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->latest()
            ->paginate($perPage);

        return $this->paginatedResponse(
            $paginator,
            $paginator->items(),
            'Daftar pengajuan pencairan dana berhasil dimuat.'
        );
    }

    /**
     * @OA\Post(
     *     path="/owner/payouts",
     *     tags={"Owner Wallet"},
     *     summary="Ajukan pencairan saldo",
     *     description="Saldo langsung ditahan saat pengajuan dibuat sampai diproses admin.",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/StorePayoutRequest")
     *     ),
     *     @OA\Response(response=201, description="Pengajuan pencairan dibuat dan saldo ditahan."),
     *     @OA\Response(response=422, description="Nominal tidak valid / saldo tidak cukup / rekening belum lengkap."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function storePayout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount'              => ['required', 'integer', 'min:1000'],
            'bank_name'           => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_holder' => ['nullable', 'string', 'max:120'],
        ]);

        $payout = $this->walletLedger->requestPayout(
            $request->user(),
            (int) $validated['amount'],
            [
                'bank_name'           => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_account_holder' => $validated['bank_account_holder'] ?? null,
            ]
        );

        return $this->successResponse(
            $payout,
            'Pengajuan pencairan dana berhasil dibuat dan saldo telah ditahan.',
            201
        );
    }
}
