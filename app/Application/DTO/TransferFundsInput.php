<?php

namespace App\Application\DTO;

final class TransferFundsInput
{
    public function __construct(
        public readonly int $fromWalletId,
        public readonly int $toWalletId,
        public readonly int $amount,
        public readonly string $idempotencyKey,
    ) {
    }

    public function toRequestPayload(): array
    {
        return [
            'from_wallet_id' => $this->fromWalletId,
            'to_wallet_id' => $this->toWalletId,
            'amount' => $this->amount,
        ];
    }
}
