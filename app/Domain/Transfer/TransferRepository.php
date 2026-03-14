<?php

namespace App\Domain\Transfer;

interface TransferRepository
{
    public function create(
        int $fromWalletId,
        int $toWalletId,
        int $amount,
        string $asset,
        string $idempotencyKey
    ): Transfer;

    public function findByIdempotencyKey(string $idempotencyKey): ?Transfer;
}
