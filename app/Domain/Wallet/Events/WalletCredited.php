<?php

namespace App\Domain\Wallet\Events;

final class WalletCredited
{
    public function __construct(
        public readonly int $walletId,
        public readonly int $amount,
    ) {
    }
}
