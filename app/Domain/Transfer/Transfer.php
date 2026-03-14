<?php

namespace App\Domain\Transfer;

final class Transfer
{
    public function __construct(
        private readonly int $id,
        private readonly int $fromWalletId,
        private readonly int $toWalletId,
        private readonly int $amount,
        private readonly string $asset,
        private readonly string $status,
        private readonly string $idempotencyKey,
    ) {
    }

    public function id(): int
    {
        return $this->id;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function idempotencyKey(): string
    {
        return $this->idempotencyKey;
    }
}
