<?php

namespace App\Services\Contracts;

use App\Models\OwnerWallet;
use App\Models\PayoutRequest;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Models\WalletMutation;

interface WalletLedgerServiceInterface
{
    /**
     * @return array{platform_fee: int, owner_net_amount: int}
     */
    public function calculateFee(int $grossAmount): array;

    public function getOrCreateWallet(string $ownerId, bool $lock = false): OwnerWallet;

    public function creditFromTagihan(TagihanSewa $tagihan): ?WalletMutation;

    public function requestPayout(User $owner, int $amount, array $bankDetails = []): PayoutRequest;

    public function completePayout(
        PayoutRequest $payout,
        ?string $proofUrl = null,
        ?string $adminNote = null,
        int $transferFee = 0
    ): PayoutRequest;

    public function rejectPayout(PayoutRequest $payout, ?string $adminNote = null): PayoutRequest;
}
