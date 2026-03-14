<?php

namespace App\Domain\Transfer\Events;

final class TransferCompleted
{
    public function __construct(
        public readonly int $transferId,
        public readonly int $fromWalletId,
        public readonly int $toWalletId,
        public readonly int $amount,
        public readonly string $asset,
    ) {
    }
}
