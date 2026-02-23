<?php

namespace App\Services;

use App\Exceptions\InsufficientFundsException;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\DB;

class WithdrawalService
{
    public function __construct(private readonly WalletService $walletService)
    {
    }

    public function create(
        int $walletId,
        int $userId,
        int $amount,
        int $fee,
        string $destinationAddress,
        string $idempotencyKey
    ): WithdrawalRequest {
        return DB::transaction(function () use ($walletId, $userId, $amount, $fee, $destinationAddress, $idempotencyKey): WithdrawalRequest {
            $existing = WithdrawalRequest::query()
                ->where('wallet_id', $walletId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $total = $amount + $fee;

            $withdrawal = WithdrawalRequest::query()->create([
                'wallet_id' => $walletId,
                'user_id' => $userId,
                'amount' => $amount,
                'fee' => $fee,
                'total_amount' => $total,
                'destination_address' => $destinationAddress,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);

            $this->walletService->hold(
                walletId: $walletId,
                amount: $total,
                idempotencyKey: sprintf('withdraw:hold:%s', $withdrawal->id),
                referenceType: WithdrawalRequest::class,
                referenceId: $withdrawal->id
            );

            return $withdrawal;
        });
    }

    public function markCompleted(int $withdrawalId, string $txHash): WithdrawalRequest
    {
        return DB::transaction(function () use ($withdrawalId, $txHash): WithdrawalRequest {
            $withdrawal = WithdrawalRequest::query()->lockForUpdate()->findOrFail($withdrawalId);

            if ($withdrawal->status === 'completed') {
                return $withdrawal;
            }

            if (!in_array($withdrawal->status, ['pending', 'processing'], true)) {
                throw new InsufficientFundsException('Withdrawal is not in a processable state.');
            }

            $withdrawal->status = 'processing';
            $withdrawal->save();

            $this->walletService->debitFromReserved(
                walletId: $withdrawal->wallet_id,
                amount: $withdrawal->total_amount,
                idempotencyKey: sprintf('withdraw:debit:%s', $withdrawal->id),
                referenceType: WithdrawalRequest::class,
                referenceId: $withdrawal->id,
                meta: ['tx_hash' => $txHash]
            );

            $withdrawal->status = 'completed';
            $withdrawal->tx_hash = $txHash;
            $withdrawal->processed_at = now();
            $withdrawal->save();

            return $withdrawal;
        });
    }

    public function markFailed(int $withdrawalId, string $reason): WithdrawalRequest
    {
        return DB::transaction(function () use ($withdrawalId, $reason): WithdrawalRequest {
            $withdrawal = WithdrawalRequest::query()->lockForUpdate()->findOrFail($withdrawalId);

            if (in_array($withdrawal->status, ['failed', 'cancelled'], true)) {
                return $withdrawal;
            }

            if ($withdrawal->status === 'completed') {
                throw new InsufficientFundsException('Completed withdrawal cannot be reverted in this flow.');
            }

            $this->walletService->release(
                walletId: $withdrawal->wallet_id,
                amount: $withdrawal->total_amount,
                idempotencyKey: sprintf('withdraw:release:%s', $withdrawal->id),
                referenceType: WithdrawalRequest::class,
                referenceId: $withdrawal->id,
                meta: ['reason' => $reason]
            );

            $withdrawal->status = 'failed';
            $withdrawal->fail_reason = $reason;
            $withdrawal->processed_at = now();
            $withdrawal->save();

            return $withdrawal;
        });
    }
}
