<?php

namespace App\Console\Commands;

use App\Application\Exceptions\ReconciliationException;
use App\Application\Services\ReconciliationService;
use App\Models\Wallet;
use Illuminate\Console\Command;

class WalletReconcileCommand extends Command
{
    protected $signature = 'wallet:reconcile';

    protected $description = 'Reconcile wallet balances against ledger entries';

    public function handle(ReconciliationService $reconciliationService): int
    {
        $walletIds = Wallet::query()->orderBy('id')->pluck('id');
        $ok = 0;
        $inconsistent = 0;

        foreach ($walletIds as $walletId) {
            try {
                $reconciliationService->checkWallet((int) $walletId);
                $ok++;
                $this->line(sprintf('OK wallet #%d', $walletId));
            } catch (ReconciliationException $exception) {
                $inconsistent++;
                $this->error(sprintf('Inconsistent wallet #%d: %s', $walletId, $exception->getMessage()));
            }
        }

        $this->newLine();
        $this->info(sprintf('OK wallets: %d', $ok));
        $this->warn(sprintf('Inconsistent wallets: %d', $inconsistent));

        return $inconsistent > 0 ? self::FAILURE : self::SUCCESS;
    }
}
