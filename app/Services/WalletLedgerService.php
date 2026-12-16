<?php

namespace App\Services;

use App\Models\OwnerWallet;
use App\Models\PayoutRequest;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Models\WalletMutation;
use App\Services\Contracts\WalletLedgerServiceInterface;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class WalletLedgerService implements WalletLedgerServiceInterface
{
    public function calculateFee(int $grossAmount): array
    {
        $gross = max(0, $grossAmount);
        $percent = max(0.0, (float) config('services.midtrans.platform_fee_percent', 5));
        $flat = max(0, (int) config('services.midtrans.platform_fee_flat', 0));

        $percentFee = (int) round(($gross * $percent) / 100);
        $platformFee = min($gross, $percentFee + $flat);
        $ownerNet = max(0, $gross - $platformFee);

        return [
            'platform_fee'     => $platformFee,
            'owner_net_amount' => $ownerNet,
        ];
    }

    public function getOrCreateWallet(string $ownerId, bool $lock = false): OwnerWallet
    {
        $query = OwnerWallet::query()->where('owner_id', $ownerId);
        if ($lock) {
            $query->lockForUpdate();
        }

        $wallet = $query->first();
        if ($wallet) {
            return $wallet;
        }

        $created = OwnerWallet::query()->firstOrCreate(
            ['owner_id' => $ownerId],
            ['balance' => 0]
        );

        if ($lock) {
            return OwnerWallet::query()
                ->where('id', $created->id)
                ->lockForUpdate()
                ->firstOrFail();
        }

        return $created;
    }

    public function creditFromTagihan(TagihanSewa $tagihan): ?WalletMutation
    {
        $tagihan->loadMissing('kost');
        $ownerId = $tagihan->kost?->user_id;

        if (!$ownerId) {
            return null;
        }

        $existing = WalletMutation::query()
            ->where('tagihan_id', $tagihan->id)
            ->where('type', 'credit')
            ->first();

        if ($existing) {
            return $existing;
        }

        $grossAmount = max(0, (int) $tagihan->total_tagihan);

        if ($tagihan->owner_net_amount !== null) {
            $platformFee = max(0, (int) $tagihan->platform_fee);
            $ownerNet = max(0, (int) $tagihan->owner_net_amount);
        } else {
            $breakdown = $this->calculateFee($grossAmount);
            $platformFee = $breakdown['platform_fee'];
            $ownerNet = $breakdown['owner_net_amount'];

            $tagihan->update([
                'platform_fee'     => $platformFee,
                'owner_net_amount' => $ownerNet,
            ]);
        }

        $wallet = $this->getOrCreateWallet($ownerId, lock: true);

        $wallet->increment('balance', $ownerNet);

        return WalletMutation::create([
            'wallet_id'    => $wallet->id,
            'tagihan_id'   => $tagihan->id,
            'kost_id'      => $tagihan->kost_id,
            'type'         => 'credit',
            'category'     => 'sewa_kamar',
            'gross_amount' => $grossAmount,
            'fee_amount'   => $platformFee,
            'net_amount'   => $ownerNet,
            'description'  => "Pembayaran sewa {$tagihan->kamar_nomor} ({$tagihan->nomor_tagihan})",
        ]);
    }

    public function requestPayout(User $owner, int $amount, array $bankDetails = []): PayoutRequest
    {
        if ($amount <= 0) {
            throw new UnprocessableEntityHttpException('Nominal penarikan harus lebih dari 0.');
        }

        return DB::transaction(function () use ($owner, $amount, $bankDetails): PayoutRequest {
            $wallet = $this->getOrCreateWallet($owner->id, lock: true);

            if ($amount > $wallet->balance) {
                throw new UnprocessableEntityHttpException('Saldo tidak mencukupi untuk penarikan ini.');
            }

            $bankName = $bankDetails['bank_name'] ?? $wallet->bank_name;
            $bankAccountNumber = $bankDetails['bank_account_number'] ?? $wallet->bank_account_number;
            $bankAccountHolder = $bankDetails['bank_account_holder'] ?? $wallet->bank_account_holder;

            if (empty($bankName) || empty($bankAccountNumber) || empty($bankAccountHolder)) {
                throw new UnprocessableEntityHttpException('Informasi rekening bank tujuan wajib dilengkapi.');
            }

            // Hold saldo segera agar tidak terjadi double-withdraw.
            $wallet->balance = max(0, $wallet->balance - $amount);
            $wallet->bank_name = $bankName;
            $wallet->bank_account_number = $bankAccountNumber;
            $wallet->bank_account_holder = $bankAccountHolder;
            $wallet->save();

            return PayoutRequest::create([
                'owner_id'            => $owner->id,
                'wallet_id'           => $wallet->id,
                'amount'              => $amount,
                'transfer_fee'        => 0,
                'status'              => 'pending',
                'bank_name'           => $bankName,
                'bank_account_number' => $bankAccountNumber,
                'bank_account_holder' => $bankAccountHolder,
            ]);
        });
    }

    public function completePayout(
        PayoutRequest $payout,
        ?string $proofUrl = null,
        ?string $adminNote = null,
        int $transferFee = 0
    ): PayoutRequest {
        return DB::transaction(function () use ($payout, $proofUrl, $adminNote, $transferFee): PayoutRequest {
            /** @var PayoutRequest $locked */
            $locked = PayoutRequest::query()
                ->where('id', $payout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'completed') {
                return $locked;
            }

            if ($locked->status === 'rejected') {
                throw new UnprocessableEntityHttpException('Pengajuan pencairan yang sudah ditolak tidak dapat diselesaikan.');
            }

            $safeFee = max(0, $transferFee);

            $locked->update([
                'status'       => 'completed',
                'proof_url'    => $proofUrl ?? $locked->proof_url,
                'admin_note'   => $adminNote ?? $locked->admin_note,
                'transfer_fee' => $safeFee,
                'processed_at' => now(),
            ]);

            WalletMutation::create([
                'wallet_id'    => $locked->wallet_id,
                'tagihan_id'   => null,
                'kost_id'      => null,
                'type'         => 'debit',
                'category'     => 'penarikan_saldo',
                'gross_amount' => $locked->amount,
                'fee_amount'   => $safeFee,
                'net_amount'   => max(0, $locked->amount - $safeFee),
                'description'  => "Penarikan saldo ke {$locked->bank_name} ({$locked->bank_account_number})",
            ]);

            return $locked->fresh(['owner', 'wallet']);
        });
    }

    public function rejectPayout(PayoutRequest $payout, ?string $adminNote = null): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $adminNote): PayoutRequest {
            /** @var PayoutRequest $locked */
            $locked = PayoutRequest::query()
                ->where('id', $payout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'rejected') {
                return $locked;
            }

            if ($locked->status === 'completed') {
                throw new UnprocessableEntityHttpException('Pengajuan pencairan yang sudah selesai tidak dapat ditolak.');
            }

            $wallet = OwnerWallet::query()
                ->where('id', $locked->wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Kembalikan saldo yang sebelumnya ditahan saat pengajuan.
            $wallet->increment('balance', $locked->amount);

            $locked->update([
                'status'       => 'rejected',
                'admin_note'   => $adminNote ?? $locked->admin_note,
                'processed_at' => now(),
            ]);

            return $locked->fresh(['owner', 'wallet']);
        });
    }
}
