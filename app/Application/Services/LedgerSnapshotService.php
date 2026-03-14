<?php

namespace App\Application\Services;

use App\Domain\Ledger\LedgerRepository;
use App\Domain\Snapshot\WalletSnapshotRepository;
use App\Domain\Wallet\WalletRepository;

final class LedgerSnapshotService
{
    public function __construct(
        private readonly WalletRepository $walletRepository,
        private readonly LedgerRepository $ledgerRepository,
        private readonly WalletSnapshotRepository $walletSnapshotRepository,
    ) {
    }

    public function snapshotWallet(int $walletId): void
    {
        $wallet = $this->walletRepository->getById($walletId);
        $lastLedgerId = $this->ledgerRepository->lastLedgerIdForWallet($walletId);

        $this->walletSnapshotRepository->create(
            walletId: $wallet->id(),
            balance: $wallet->balance(),
            lastLedgerId: $lastLedgerId,
        );
    }
}
