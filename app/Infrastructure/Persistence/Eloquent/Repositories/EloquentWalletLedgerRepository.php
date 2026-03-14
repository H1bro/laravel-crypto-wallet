<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Wallet\WalletLedgerRepository;
use App\Models\WalletLedgerEntry;

class EloquentWalletLedgerRepository implements WalletLedgerRepository
{
    public function append(
        int $walletId,
        string $direction,
        string $type,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $meta = []
    ): void {
        WalletLedgerEntry::query()->firstOrCreate(
            [
                'wallet_id' => $walletId,
                'idempotency_key' => $idempotencyKey,
            ],
            [
                'direction' => $direction,
                'type' => $type,
                'status' => 'completed',
                'amount' => $amount,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'meta' => $meta,
                'occurred_at' => now(),
            ]
        );
    }
}
