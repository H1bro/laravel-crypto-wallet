<?php

namespace App\Domain\Locking;

interface WalletLockService
{
    /**
     * @param array<int, int> $walletIds
     */
    public function withWalletLocks(array $walletIds, callable $criticalSection, int $ttlSeconds = 15);
}
