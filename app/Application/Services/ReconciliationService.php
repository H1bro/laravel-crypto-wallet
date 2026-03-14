<?php

namespace App\Application\Services;

use App\Application\Exceptions\ReconciliationException;
use App\Domain\Ledger\LedgerRepository;
use App\Domain\Wallet\WalletRepository;

final class ReconciliationService
{
    public function __construct(
        private readonly WalletRepository $walletRepository,
        private readonly LedgerRepository $ledgerRepository,
    ) {
    }

    public function checkWallet(int $walletId): void
    {
        $wallet = $this->walletRepository->getById($walletId);
        $ledgerSum = $this->ledgerRepository->sumSignedByWallet($walletId);

        if ($wallet->balance() !== $ledgerSum) {
            throw new ReconciliationException(sprintf(
                'Wallet %d inconsistent: balance=%d, ledger_sum=%d.',
                $walletId,
                $wallet->balance(),
                $ledgerSum
            ));
        }
    }
}
