<?php

namespace App\Domain\Wallet\Events;

final class WalletDebited
{
    public function __construct(
        public readonly int $walletId,
        public readonly int $amount,
    ) {
    }
}
