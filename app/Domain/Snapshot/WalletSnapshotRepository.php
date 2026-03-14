<?php

namespace App\Domain\Snapshot;

interface WalletSnapshotRepository
{
    public function create(int $walletId, int $balance, ?int $lastLedgerId): void;
}
