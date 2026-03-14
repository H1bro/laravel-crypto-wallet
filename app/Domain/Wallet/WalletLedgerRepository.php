<?php

namespace App\Domain\Wallet;

interface WalletLedgerRepository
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
    ): void;
}
