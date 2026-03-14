<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\Snapshot\WalletSnapshotRepository;
use App\Infrastructure\Persistence\Eloquent\Models\WalletSnapshotModel;

class EloquentWalletSnapshotRepository implements WalletSnapshotRepository
{
    public function create(int $walletId, int $balance, ?int $lastLedgerId): void
    {
        WalletSnapshotModel::query()->create([
            'wallet_id' => $walletId,
            'balance' => $balance,
            'last_ledger_id' => $lastLedgerId,
            'created_at' => now(),
        ]);
    }
}
