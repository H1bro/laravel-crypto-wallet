<?php

namespace App\Infrastructure\Locking;

use App\Domain\Locking\WalletLockService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class RedisWalletLockService implements WalletLockService
{
    public function withWalletLocks(array $walletIds, callable $criticalSection, int $ttlSeconds = 15)
    {
        $walletIds = array_values(array_unique(array_map('intval', $walletIds)));
        sort($walletIds);

        $locks = [];

        try {
            foreach ($walletIds as $walletId) {
                $key = sprintf('wallet_lock:%d', $walletId);
                $lock = Cache::lock($key, $ttlSeconds);

                try {
                    $lock->block(5);
                } catch (LockTimeoutException $exception) {
                    throw new RuntimeException(sprintf('Failed to acquire wallet lock for wallet %d.', $walletId), 0, $exception);
                }

                $locks[] = $lock;
            }

            return $criticalSection();
        } finally {
            foreach (array_reverse($locks) as $lock) {
                $lock->release();
            }
        }
    }
}
