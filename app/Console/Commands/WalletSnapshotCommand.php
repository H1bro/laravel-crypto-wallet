<?php

namespace App\Console\Commands;

use App\Application\Services\LedgerSnapshotService;
use App\Models\Wallet;
use Illuminate\Console\Command;

class WalletSnapshotCommand extends Command
{
    protected $signature = 'wallet:snapshot {--wallet_id=}';

    protected $description = 'Create ledger snapshots for wallets';

    public function handle(LedgerSnapshotService $snapshotService): int
    {
        $walletId = $this->option('wallet_id');

        if ($walletId !== null) {
            $snapshotService->snapshotWallet((int) $walletId);
            $this->info(sprintf('Snapshot created for wallet #%d', (int) $walletId));

            return self::SUCCESS;
        }

        $walletIds = Wallet::query()->orderBy('id')->pluck('id');

        foreach ($walletIds as $id) {
            $snapshotService->snapshotWallet((int) $id);
        }

        $this->info(sprintf('Snapshots created for %d wallets', count($walletIds)));

        return self::SUCCESS;
    }
}
