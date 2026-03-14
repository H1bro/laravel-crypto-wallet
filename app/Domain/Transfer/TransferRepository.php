<?php

namespace App\Domain\Transfer;

use DateTimeImmutable;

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

    public function countOutgoingSince(int $walletId, DateTimeImmutable $since): int;

    public function sumOutgoingAmountSince(int $walletId, DateTimeImmutable $since): int;
}
