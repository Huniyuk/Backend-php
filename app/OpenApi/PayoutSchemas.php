<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Schema untuk dompet owner, mutasi saldo, dan pencairan dana.
 *
 * @OA\Schema(
 *     schema="OwnerWallet",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="owner_id", type="string"),
 *     @OA\Property(property="balance", type="integer", example=1500000),
 *     @OA\Property(property="pending_payout", type="integer", example=500000),
 *     @OA\Property(property="bank_name", type="string", nullable=true, example="BCA"),
 *     @OA\Property(property="bank_account_number", type="string", nullable=true, example="1234567890"),
 *     @OA\Property(property="bank_account_holder", type="string", nullable=true, example="Budi Santoso"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
 * )
 * @OA\Schema(
 *     schema="WalletMutation",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="type", type="string", enum={"credit", "debit"}),
 *     @OA\Property(property="category", type="string", example="sewa_kamar"),
 *     @OA\Property(property="kost_id", type="string", nullable=true),
 *     @OA\Property(property="nama_kost", type="string", nullable=true),
 *     @OA\Property(property="nomor_kamar", type="string", nullable=true),
 *     @OA\Property(property="penyewa", type="string", nullable=true),
 *     @OA\Property(property="gross_amount", type="integer", example=1500000),
 *     @OA\Property(property="fee_amount", type="integer", example=75000),
 *     @OA\Property(property="net_amount", type="integer", example=1425000),
 *     @OA\Property(property="description", type="string", nullable=true),
 *     @OA\Property(property="status", type="string", example="sukses"),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 * @OA\Schema(
 *     schema="PayoutRequest",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="owner_id", type="string"),
 *     @OA\Property(property="wallet_id", type="string", format="uuid"),
 *     @OA\Property(property="amount", type="integer", example=100000),
 *     @OA\Property(property="transfer_fee", type="integer", example=0),
 *     @OA\Property(property="status", type="string", enum={"pending", "approved", "completed", "rejected"}),
 *     @OA\Property(property="bank_name", type="string", nullable=true),
 *     @OA\Property(property="bank_account_number", type="string", nullable=true),
 *     @OA\Property(property="bank_account_holder", type="string", nullable=true),
 *     @OA\Property(property="proof_url", type="string", nullable=true),
 *     @OA\Property(property="admin_note", type="string", nullable=true),
 *     @OA\Property(property="processed_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time")
 * )
 * @OA\Schema(
 *     schema="StorePayoutRequest",
 *     required={"amount"},
 *     @OA\Property(property="amount", type="integer", minimum=1000, example=100000),
 *     @OA\Property(property="bank_name", type="string", maxLength=100, example="BCA"),
 *     @OA\Property(property="bank_account_number", type="string", maxLength=50, example="1234567890"),
 *     @OA\Property(property="bank_account_holder", type="string", maxLength=120, example="Budi Santoso")
 * )
 * @OA\Schema(
 *     schema="CompletePayoutRequest",
 *     @OA\Property(property="proof_url", type="string", maxLength=255),
 *     @OA\Property(property="admin_note", type="string", maxLength=1000),
 *     @OA\Property(property="transfer_fee", type="integer", minimum=0)
 * )
 * @OA\Schema(
 *     schema="RejectPayoutRequest",
 *     @OA\Property(property="admin_note", type="string", maxLength=1000)
 * )
 */
class PayoutSchemas
{
}
